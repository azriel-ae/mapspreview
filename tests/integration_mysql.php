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
use Placefolio\Services\MonthlyPlacesApiQuota;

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
$month = (new DateTimeImmutable('first day of this month'))->format('Y-m-d');
$pdo = Database::connection();

try {
    $location = (new LocationResolver())->resolve('https://www.google.com/maps/place/Integration+Cafe/@37.5665,126.9780,15z');
    $check($location['valid'] === true, 'fixture Maps URL should resolve');
    $repo = new ProjectRepository($pdo);
    $projectId = $repo->createForSession($sessionHash, $location);
    $check(is_array($repo->findLocation($projectId, $sessionHash)), 'owner session can read its location');
    $check($repo->findLocation($projectId, hash('sha256', random_bytes(32))) === null, 'another session cannot read the location');

    putenv('RATE_LIMIT_PER_MINUTE=2');
    $check(RateLimiter::hit($pdo, $sessionHash, $route), 'first request is allowed');
    $check(RateLimiter::hit($pdo, $sessionHash, $route), 'second request is allowed at limit');
    $check(!RateLimiter::hit($pdo, $sessionHash, $route), 'request above rate limit is blocked');

    $pdo->prepare('DELETE FROM provider_monthly_usage WHERE provider_code = ? AND month_start = ?')->execute(['google_places_api', $month]);
    $workers = 8;
    $tmp = sys_get_temp_dir() . '/placefolio-quota-' . bin2hex(random_bytes(6));
    $pids = [];
    for ($i = 0; $i < $workers; $i++) {
        $pid = pcntl_fork();
        if ($pid === -1) throw new RuntimeException('Unable to fork quota worker');
        if ($pid === 0) {
            try {
                $childDb = new PDO(
                    'mysql:host=' . Database::env('DB_HOST', '127.0.0.1') . ';port=' . Database::env('DB_PORT', '3306') . ';dbname=' . Database::env('DB_NAME') . ';charset=utf8mb4',
                    Database::env('DB_USER'), Database::env('DB_PASSWORD', ''),
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
                );
                $reserved = (new MonthlyPlacesApiQuota($childDb, 3))->reserve();
                file_put_contents($tmp . '-' . $i, $reserved ? '1' : '0', LOCK_EX);
                exit(0);
            } catch (Throwable $e) {
                file_put_contents($tmp . '-' . $i, 'error:' . $e->getMessage(), LOCK_EX);
                exit(1);
            }
        }
        $pids[] = $pid;
    }
    foreach ($pids as $pid) {
        pcntl_waitpid($pid, $status);
        $check(pcntl_wifexited($status) && pcntl_wexitstatus($status) === 0, 'quota worker exited cleanly');
    }
    $wins = 0;
    for ($i = 0; $i < $workers; $i++) {
        $result = @file_get_contents($tmp . '-' . $i);
        @unlink($tmp . '-' . $i);
        if ($result === '1') $wins++;
        elseif ($result !== '0') throw new RuntimeException('Quota worker returned invalid result: ' . (string) $result);
    }
    $check($wins === 3, 'exactly three concurrent Places API reservations fit the monthly cap');
    // Forked PHP workers inherit PDO file descriptors; reconnect in the parent before using PDO again.
    $pdo = new PDO(
        'mysql:host=' . Database::env('DB_HOST', '127.0.0.1') . ';port=' . Database::env('DB_PORT', '3306') . ';dbname=' . Database::env('DB_NAME') . ';charset=utf8mb4',
        Database::env('DB_USER'), Database::env('DB_PASSWORD', ''),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
    );
    $repo = new ProjectRepository($pdo);
    $used = $pdo->prepare('SELECT requests_reserved FROM provider_monthly_usage WHERE provider_code = ? AND month_start = ?');
    $used->execute(['google_places_api', $month]);
    $check((int) $used->fetchColumn() === 3, 'database quota counter matches successful reservations');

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
    $check($repo->findLocation($projectId, $sessionHash) === null, 'expired session and dependent project are deleted');

    $pdo->prepare('DELETE FROM api_usage WHERE route = ?')->execute([$route]);
    $pdo->prepare('DELETE FROM provider_monthly_usage WHERE provider_code = ? AND month_start = ?')->execute(['google_places_api', $month]);
    echo "PASS: {$checks} MySQL integration assertions (session isolation, rate limit, 8-way quota race, cleanup).\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'FAIL after ' . $checks . ' checks: ' . $error->getMessage() . PHP_EOL);
    exit(1);
} finally {
    $pdo->prepare('DELETE FROM api_usage WHERE route = ?')->execute([$route]);
    $pdo->prepare('DELETE FROM anonymous_sessions WHERE session_hash = ?')->execute([$sessionHash]);
    $pdo->prepare('DELETE FROM provider_monthly_usage WHERE provider_code = ? AND month_start = ?')->execute(['google_places_api', $month]);
}
