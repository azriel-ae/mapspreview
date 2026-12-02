<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only\n");
    exit(1);
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'Placefolio\\';
    if (!str_starts_with($class, $prefix)) return;
    $file = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) require $file;
});

if (!Placefolio\Core\Database::configured()) {
    fwrite(STDERR, "Database is not configured; cleanup was not run.\n");
    exit(2);
}

try {
    $db = Placefolio\Core\Database::connection();
    $db->beginTransaction();
    $sessions = $db->exec('DELETE FROM anonymous_sessions WHERE expires_at <= NOW()');
    $usage = $db->exec('DELETE FROM api_usage WHERE occurred_at < DATE_SUB(NOW(), INTERVAL 30 DAY)');
    $activity = $db->exec('DELETE FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)');
    $jobs = $db->exec('DELETE FROM cleanup_jobs WHERE completed_at < DATE_SUB(NOW(), INTERVAL 90 DAY)');
    $budgets = $db->exec('DELETE FROM provider_monthly_usage WHERE month_start < DATE_SUB(CURRENT_DATE(), INTERVAL 12 MONTH)');
    $db->commit();
    printf("Cleanup complete: %d expired sessions, %d old API logs, %d old activity logs, %d old cleanup records, %d old provider budget rows removed.\n", $sessions, $usage, $activity, $jobs, $budgets);
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Placefolio cleanup failed: ' . $error->getMessage());
    fwrite(STDERR, "Cleanup failed. Check application logs.\n");
    exit(1);
}
