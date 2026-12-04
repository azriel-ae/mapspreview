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
use Placefolio\Repositories\ManualPhotoRepository;
use Placefolio\Repositories\ProjectRepository;
use Placefolio\Services\LocationResolver;
use Placefolio\Services\ManualPhotoStorage;

if (Database::env('APP_ENV') !== 'test' || Database::env('DB_NAME') !== 'placefolio_test') {
    fwrite(STDERR, "Refusing integration test: set APP_ENV=test and DB_NAME=placefolio_test.\n");
    exit(2);
}

$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void {
    $checks++;
    if (!$ok) throw new RuntimeException($message);
};
$sessionHash = hash('sha256', random_bytes(32));
$route = 'integration.' . bin2hex(random_bytes(8));
$pdo = Database::connection();
$storage = new ManualPhotoStorage();
$storageKey = bin2hex(random_bytes(16)) . '.jpg';
$storagePath = $storage->pathFor($storageKey);

try {
    $location = (new LocationResolver())->resolve('https://www.google.com/maps/place/Integration+Cafe/@37.5665,126.9780,15z');
    $check($location['valid'] === true, 'fixture Maps URL should resolve locally');
    $projects = new ProjectRepository($pdo);
    $projectId = $projects->createForSession($sessionHash, $location);
    $check(is_array($projects->findLocation($projectId, $sessionHash)), 'owner session can read its location');
    $check($projects->findLocation($projectId, hash('sha256', random_bytes(32))) === null, 'another session cannot read the location');

    $photos = new ManualPhotoRepository($pdo);
    if (!is_dir(dirname($storagePath)) && !mkdir(dirname($storagePath), 0750, true) && !is_dir(dirname($storagePath))) {
        throw new RuntimeException('Unable to create the private test upload directory.');
    }
    file_put_contents($storagePath, 'integration-file');
    $photoId = $photos->addForProject($projectId, $sessionHash, [
        'storage_key' => $storageKey,
        'mime_type' => 'image/jpeg',
        'byte_size' => 1234,
    ], 'integration.jpg', 'Fixture upload');
    $listed = $photos->listForProject($projectId, $sessionHash);
    $check(count($listed) === 1 && $listed[0]['id'] === $photoId, 'owner session can list manually uploaded photos');
    $check($photos->findForSession($photoId, $sessionHash) !== null, 'owner session can read a manual photo record');
    $check($photos->findForSession($photoId, hash('sha256', random_bytes(32))) === null, 'another session cannot read a manual photo record');

    putenv('RATE_LIMIT_PER_MINUTE=2');
    $check(RateLimiter::hit($pdo, $sessionHash, $route), 'first request is allowed');
    $check(RateLimiter::hit($pdo, $sessionHash, $route), 'second request is allowed at limit');
    $check(!RateLimiter::hit($pdo, $sessionHash, $route), 'request above the limit is blocked');

    $pdo->prepare('UPDATE anonymous_sessions SET expires_at = DATE_SUB(NOW(), INTERVAL 1 DAY) WHERE session_hash = ?')->execute([$sessionHash]);
    $command = [PHP_BINARY, dirname(__DIR__) . '/bin/cleanup.php'];
    $proc = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname(__DIR__));
    if (!is_resource($proc)) throw new RuntimeException('Could not start cleanup CLI');
    fclose($pipes[0]);
    $cleanupOut = stream_get_contents($pipes[1]); fclose($pipes[1]);
    $cleanupErr = stream_get_contents($pipes[2]); fclose($pipes[2]);
    $cleanupCode = proc_close($proc);
    $check($cleanupCode === 0, 'cleanup CLI succeeds: ' . trim((string) $cleanupErr));
    $check(str_contains((string) $cleanupOut, '1 expired sessions'), 'cleanup reports removal of the expired test session');
    $check($projects->findLocation($projectId, $sessionHash) === null, 'expired session and dependent project are deleted');
    $check($photos->findForSession($photoId, $sessionHash) === null, 'manual photo metadata cascades with the expired project');
    $check(!is_file($storagePath), 'cleanup removes the expired private photo file');

    $pdo->prepare('DELETE FROM api_usage WHERE route = ?')->execute([$route]);
    echo "PASS: {$checks} MySQL integration assertions (session ownership, manual photos, rate limit, expiry cleanup).\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'FAIL after ' . $checks . ' checks: ' . $error->getMessage() . PHP_EOL);
    exit(1);
} finally {
    if (is_file($storagePath)) @unlink($storagePath);
    $pdo->prepare('DELETE FROM api_usage WHERE route = ?')->execute([$route]);
    $pdo->prepare('DELETE FROM anonymous_sessions WHERE session_hash = ?')->execute([$sessionHash]);
}
