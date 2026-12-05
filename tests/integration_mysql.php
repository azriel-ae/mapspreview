<?php
declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $prefix = 'Placefolio\\';
    if (!str_starts_with($class, $prefix)) return;
    $file = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) require $file;
});

use Placefolio\Core\Database;
use Placefolio\Core\RateLimiter;
use Placefolio\Repositories\ProjectRepository;
use Placefolio\Services\GooglePlacesPhotoException;
use Placefolio\Services\GooglePlacesPhotoProvider;
use Placefolio\Services\LocationResolver;

$effectiveName = null;
$databaseUrl = Database::env('DATABASE_URL');
if ($databaseUrl !== null) {
    $parts = parse_url($databaseUrl);
    $effectiveName = is_array($parts) ? rawurldecode(ltrim((string) ($parts['path'] ?? ''), '/')) : null;
} else {
    $effectiveName = Database::env('DB_NAME');
}
if (Database::env('APP_ENV') !== 'test' || $effectiveName !== 'placefolio_test') {
    fwrite(STDERR, "Refusing integration test: effective MySQL database must be placefolio_test and APP_ENV=test.\n");
    exit(2);
}

$pdo = Database::connection();
if ((string) $pdo->query('SELECT DATABASE()')->fetchColumn() !== 'placefolio_test') {
    fwrite(STDERR, "Refusing integration test: connected database is not placefolio_test.\n");
    exit(2);
}

$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void {
    $checks++;
    if (!$ok) throw new RuntimeException($message);
};
$sessionHash = hash('sha256', random_bytes(32));
$route = 'integration.' . bin2hex(random_bytes(8));
$projectId = null;
$testFailure = null;
$legacyPhotoId = null;
$testMonth = (new DateTimeImmutable('now'))->format('Y-m-01');

try {
    $location = (new LocationResolver())->resolve('https://www.google.com/maps/place/Integration+Cafe/@37.5665,126.9780,15z?query_place_id=ChIJ12345');
    $check($location['valid'] === true && $location['place_id'] === 'ChIJ12345', 'fixture Maps URL is parsed locally with a Place ID');
    $projects = new ProjectRepository($pdo);
    $projectId = $projects->createForSession($sessionHash, $location);
    $ownerLocation = $projects->findLocation($projectId, $sessionHash);
    $check(is_array($ownerLocation), 'owner session can read its temporary location');
    $check($projects->findLocation($projectId, hash('sha256', random_bytes(32))) === null, 'another anonymous session cannot read the project');
    $expires = strtotime((string) ($ownerLocation['expires_at'] ?? ''));
    $check($expires !== false && $expires > time() && $expires <= time() + 7 * 86400 + 60, 'temporary project has a maximum seven-day expiry');

    $pdo->prepare('DELETE FROM provider_monthly_usage WHERE provider_code = ? AND month_start = ?')->execute(['google_places_new', $testMonth]);
    $_ENV['GOOGLE_PLACES_ENABLED'] = 'false';
    $_ENV['GOOGLE_PLACES_OWNER_APPROVED'] = 'false';
    $_ENV['GOOGLE_PLACES_API_KEY'] = '';
    $_ENV['GOOGLE_PLACES_MONTHLY_REQUEST_LIMIT'] = '2';
    $_ENV['GOOGLE_PLACES_MAX_PHOTOS_PER_PLACE'] = '1';
    $outbound = [];
    $transport = static function (string $url, array $headers) use (&$outbound): array {
        $outbound[] = ['url' => $url, 'headers' => $headers];
        if (str_contains($url, '/media?')) {
            return ['status' => 200, 'body' => json_encode(['photoUri' => 'https://lh3.googleusercontent.com/test-photo'])];
        }
        return ['status' => 200, 'body' => json_encode([
            'googleMapsUri' => 'https://maps.google.com/maps/place/Integration+Cafe',
            'photos' => [[
                'name' => 'places/ChIJ12345/photos/photo_123',
                'authorAttributions' => [[
                    'displayName' => 'Test Photo Attribution',
                    'uri' => 'https://www.google.com/maps/contrib/123',
                    'photoUri' => 'https://lh3.googleusercontent.com/test-avatar',
                ]],
            ]],
        ])];
    };
    $provider = new GooglePlacesPhotoProvider($pdo, $transport);
    $disabledDenied = false;
    try {
        $provider->retrieve('ChIJ12345');
    } catch (GooglePlacesPhotoException) {
        $disabledDenied = true;
    }
    $check($disabledDenied && $outbound === [], 'disabled Google provider makes zero outbound requests');

    $_ENV['GOOGLE_PLACES_ENABLED'] = 'true';
    $_ENV['GOOGLE_PLACES_OWNER_APPROVED'] = 'true';
    $_ENV['GOOGLE_PLACES_API_KEY'] = 'mock-only-not-a-real-key';
    $photos = $provider->retrieve('ChIJ12345');
    $check(count($photos) === 1 && $photos[0]['permission_status'] === 'display-only', 'mock Places result is identified as display-only');
    $check($photos[0]['download_eligible'] === false && $photos[0]['storage_eligible'] === false, 'Places result cannot be downloaded or stored by the application');
    $check($photos[0]['attributions'][0]['name'] === 'Test Photo Attribution' && str_contains($photos[0]['source_url'], 'maps.google.com'), 'photo attribution and Google Maps source are returned');
    $check(!array_key_exists('source_reference', $photos[0]), 'photo resource names are not exposed in the transient response');
    $check(count($outbound) === 2 && ($outbound[0]['headers']['X-Goog-FieldMask'] ?? '') === 'photos,googleMapsUri', 'mock requests only photo fields and never reviews');
    $usage = $pdo->prepare('SELECT requests_reserved FROM provider_monthly_usage WHERE provider_code = ? AND month_start = ?');
    $usage->execute(['google_places_new', $testMonth]);
    $check((int) $usage->fetchColumn() === 2, 'provider monthly ledger counts each Places request');

    $limitDenied = false;
    try {
        $provider->retrieve('ChIJ12345');
    } catch (GooglePlacesPhotoException $error) {
        $limitDenied = $error->getCode() === 429;
    }
    $check($limitDenied && count($outbound) === 2, 'monthly request cap blocks additional provider calls before transport');

    $pdo->prepare('DELETE FROM provider_monthly_usage WHERE provider_code = ? AND month_start = ?')->execute(['google_places_new', $testMonth]);
    $throttledCalls = 0;
    $throttledProvider = new GooglePlacesPhotoProvider($pdo, static function (string $url, array $headers) use (&$throttledCalls): array {
        $throttledCalls++;
        return ['status' => 429, 'body' => json_encode(['error' => 'mock throttled'])];
    });
    $upstreamThrottlePreserved = false;
    try {
        $throttledProvider->retrieve('ChIJ12345');
    } catch (GooglePlacesPhotoException $error) {
        $upstreamThrottlePreserved = $error->getCode() === 429;
    }
    $check($upstreamThrottlePreserved && $throttledCalls === 1, 'upstream Places HTTP 429 is preserved without retrying the request');
    unset($_ENV['GOOGLE_PLACES_ENABLED'], $_ENV['GOOGLE_PLACES_OWNER_APPROVED'], $_ENV['GOOGLE_PLACES_API_KEY'], $_ENV['GOOGLE_PLACES_MONTHLY_REQUEST_LIMIT'], $_ENV['GOOGLE_PLACES_MAX_PHOTOS_PER_PLACE']);

    putenv('RATE_LIMIT_PER_MINUTE=2');
    $check(RateLimiter::hit($pdo, $sessionHash, $route), 'first rate-limited route request is allowed');
    $check(RateLimiter::hit($pdo, $sessionHash, $route), 'request at the configured per-route limit is allowed');
    $check(!RateLimiter::hit($pdo, $sessionHash, $route), 'request above the per-route limit is blocked');

    $reportCommand = [PHP_BINARY, dirname(__DIR__) . '/bin/storage-report.php'];
    $reportProc = proc_open($reportCommand, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $reportPipes, dirname(__DIR__));
    if (!is_resource($reportProc)) throw new RuntimeException('Could not start the project storage report');
    fclose($reportPipes[0]);
    $reportOut = stream_get_contents($reportPipes[1]); fclose($reportPipes[1]);
    $reportErr = stream_get_contents($reportPipes[2]); fclose($reportPipes[2]);
    $reportCode = proc_close($reportProc);
    $check($reportCode === 0 && str_contains((string) $reportOut, 'Placefolio temporary-project report'), 'read-only storage report covers projects and database');

    $legacyTable = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
    $legacyTable->execute(['manual_photos']);
    if ((int) $legacyTable->fetchColumn() > 0) {
        $legacyPhotoId = bin2hex(random_bytes(16));
        $legacyInsert = $pdo->prepare(
            'INSERT INTO manual_photos (id, project_id, storage_key, original_name, mime_type, byte_size) '
            . 'VALUES (UNHEX(?), UNHEX(?), ?, ?, ?, ?)'
        );
        $legacyInsert->execute([$legacyPhotoId, $projectId, bin2hex(random_bytes(20)), 'legacy-safety-fixture.jpg', 'image/jpeg', 1]);
    }
    $expireFixture = $pdo->prepare(
        'UPDATE anonymous_sessions s JOIN temporary_workspaces w ON w.anonymous_session_id = s.id '
        . 'JOIN projects p ON p.workspace_id = w.id '
        . 'SET s.expires_at = DATE_SUB(NOW(), INTERVAL 1 DAY), '
        . 'w.expires_at = DATE_SUB(NOW(), INTERVAL 1 DAY), p.expires_at = DATE_SUB(NOW(), INTERVAL 1 DAY) '
        . 'WHERE s.session_hash = ?'
    );
    $expireFixture->execute([$sessionHash]);
    $command = [PHP_BINARY, dirname(__DIR__) . '/bin/cleanup.php'];
    $proc = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname(__DIR__));
    if (!is_resource($proc)) throw new RuntimeException('Could not start cleanup CLI');
    fclose($pipes[0]);
    $cleanupOut = stream_get_contents($pipes[1]); fclose($pipes[1]);
    $cleanupErr = stream_get_contents($pipes[2]); fclose($pipes[2]);
    $cleanupCode = proc_close($proc);
    $check($cleanupCode === 0, 'cleanup CLI succeeds: ' . trim((string) $cleanupErr));
    if ($legacyPhotoId !== null) {
        $legacyPhotoCheck = $pdo->prepare('SELECT COUNT(*) FROM manual_photos WHERE id = UNHEX(?)');
        $legacyPhotoCheck->execute([$legacyPhotoId]);
        $projectCheck = $pdo->prepare('SELECT COUNT(*) FROM projects WHERE id = UNHEX(?)');
        $projectCheck->execute([$projectId]);
        $check(
            str_contains((string) $cleanupOut, '1 expired legacy projects retained')
                && (int) $legacyPhotoCheck->fetchColumn() === 1
                && (int) $projectCheck->fetchColumn() === 1,
            'cleanup preserves an expired project while a legacy photo row references it'
        );
        $pdo->prepare('DELETE FROM manual_photos WHERE id = UNHEX(?)')->execute([$legacyPhotoId]);
        $proc = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname(__DIR__));
        if (!is_resource($proc)) throw new RuntimeException('Could not restart cleanup CLI after legacy fixture removal');
        fclose($pipes[0]);
        $cleanupOut = stream_get_contents($pipes[1]); fclose($pipes[1]);
        $cleanupErr = stream_get_contents($pipes[2]); fclose($pipes[2]);
        $cleanupCode = proc_close($proc);
        $check($cleanupCode === 0 && str_contains((string) $cleanupOut, '1 expired projects'), 'cleanup removes the expired project after its legacy reference is removed: ' . trim((string) $cleanupErr));
    } else {
        $check(str_contains((string) $cleanupOut, '1 expired sessions'), 'cleanup reports removal of the expired test session');
    }
    $check($projects->findLocation($projectId, $sessionHash) === null, 'expired session and dependent project are deleted');

    $pdo->prepare('DELETE FROM api_usage WHERE route = ?')->execute([$route]);
    $pdo->prepare('DELETE FROM provider_monthly_usage WHERE provider_code = ? AND month_start = ?')->execute(['google_places_new', $testMonth]);
    $projectId = null;
    echo "PASS: {$checks} MySQL integration assertions (project isolation, provider mock and cap, rate limit, report, expiry cleanup).\n";
} catch (Throwable $error) {
    $testFailure = $error;
} finally {
    unset($_ENV['GOOGLE_PLACES_ENABLED'], $_ENV['GOOGLE_PLACES_OWNER_APPROVED'], $_ENV['GOOGLE_PLACES_API_KEY'], $_ENV['GOOGLE_PLACES_MONTHLY_REQUEST_LIMIT'], $_ENV['GOOGLE_PLACES_MAX_PHOTOS_PER_PLACE']);
    $pdo->prepare('DELETE FROM api_usage WHERE route = ?')->execute([$route]);
    $pdo->prepare('DELETE FROM provider_monthly_usage WHERE provider_code = ? AND month_start = ?')->execute(['google_places_new', $testMonth]);
    $pdo->prepare('DELETE FROM anonymous_sessions WHERE session_hash = ?')->execute([$sessionHash]);
}
if ($testFailure instanceof Throwable) {
    fwrite(STDERR, 'FAIL after ' . $checks . ' checks: ' . $testFailure->getMessage() . PHP_EOL);
    exit(1);
}
