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
use Placefolio\Services\LocationResolver;
use Placefolio\Services\PhotoProviderRegistry;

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
$legacyPhotoId = null;
$testFailure = null;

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

    $providerStatus = (new PhotoProviderRegistry())->availabilityFor($ownerLocation);
    $check($providerStatus['available'] === false && $providerStatus['provider'] === null, 'empty source registry returns no photo provider');
    $check(str_contains($providerStatus['message'], 'tidak mengirim permintaan foto'), 'empty registry explicitly prevents photo requests');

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
    $check($reportCode === 0 && str_contains((string) $reportOut, 'Placefolio temporary-project report'), 'read-only storage report covers projects and database: ' . trim((string) $reportErr));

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
        $check($cleanupCode === 0 && str_contains((string) $cleanupOut, '1 expired projects'), 'cleanup removes project after its legacy reference is removed: ' . trim((string) $cleanupErr));
    } else {
        $check(str_contains((string) $cleanupOut, '1 expired sessions'), 'cleanup reports removal of the expired test session');
    }
    $check($projects->findLocation($projectId, $sessionHash) === null, 'expired session and dependent project are deleted');

    $pdo->prepare('DELETE FROM api_usage WHERE route = ?')->execute([$route]);
    $projectId = null;
    echo "PASS: {$checks} MySQL integration assertions (project isolation, empty provider registry, rate limit, report, expiry cleanup).\n";
} catch (Throwable $error) {
    $testFailure = $error;
} finally {
    $pdo->prepare('DELETE FROM api_usage WHERE route = ?')->execute([$route]);
    $pdo->prepare('DELETE FROM anonymous_sessions WHERE session_hash = ?')->execute([$sessionHash]);
}
if ($testFailure instanceof Throwable) {
    fwrite(STDERR, 'FAIL after ' . $checks . ' checks: ' . $testFailure->getMessage() . PHP_EOL);
    exit(1);
}
