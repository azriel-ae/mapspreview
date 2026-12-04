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
    $expiredFiles = $db->query(
        'SELECT DISTINCT m.storage_key FROM manual_photos m JOIN projects p ON p.id = m.project_id '
        . 'JOIN temporary_workspaces w ON w.id = p.workspace_id JOIN anonymous_sessions s ON s.id = w.anonymous_session_id '
        . 'WHERE p.expires_at <= NOW() OR s.expires_at <= NOW()'
    )->fetchAll(PDO::FETCH_COLUMN);

    $db->beginTransaction();
    $projects = $db->exec('DELETE FROM projects WHERE expires_at <= NOW()');
    $sessions = $db->exec('DELETE FROM anonymous_sessions WHERE expires_at <= NOW()');
    $usage = $db->exec('DELETE FROM api_usage WHERE occurred_at < DATE_SUB(NOW(), INTERVAL 30 DAY)');
    $activity = $db->exec('DELETE FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)');
    $jobs = $db->exec('DELETE FROM cleanup_jobs WHERE completed_at < DATE_SUB(NOW(), INTERVAL 90 DAY)');
    $budgets = $db->exec('DELETE FROM provider_monthly_usage WHERE month_start < DATE_SUB(CURRENT_DATE(), INTERVAL 12 MONTH)');
    $db->commit();

    $storage = new Placefolio\Services\ManualPhotoStorage();
    $orphanedFiles = 0;
    foreach ($expiredFiles as $key) {
        if (is_string($key) && !$storage->delete($key)) $orphanedFiles++;
    }
    if ($orphanedFiles > 0) error_log('Placefolio cleanup could not remove ' . $orphanedFiles . ' expired manual photo file(s).');
    printf(
        "Cleanup complete: %d expired projects, %d expired sessions, %d old API logs, %d old activity logs, %d old cleanup records, %d old provider budget rows removed; %d expired photo files could not be removed.\n",
        $projects,
        $sessions,
        $usage,
        $activity,
        $jobs,
        $budgets,
        $orphanedFiles,
    );
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Placefolio cleanup failed: ' . $error->getMessage());
    fwrite(STDERR, "Cleanup failed. Check application logs.\n");
    exit(1);
}
