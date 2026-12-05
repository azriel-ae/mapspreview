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
    $schemaName = (string) $db->query('SELECT DATABASE()')->fetchColumn();
    $tableCheck = $db->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = :schema AND table_name = :table');
    $tableCheck->execute(['schema' => $schemaName, 'table' => 'manual_photos']);
    $legacyTablePresent = (int) $tableCheck->fetchColumn() > 0;
    $legacyExpiredProjects = 0;

    $db->beginTransaction();
    if ($legacyTablePresent) {
        $legacyExpiredProjects = (int) $db->query(
            'SELECT COUNT(DISTINCT p.id) FROM projects p JOIN manual_photos m ON m.project_id = p.id '
            . 'JOIN temporary_workspaces w ON w.id = p.workspace_id JOIN anonymous_sessions s ON s.id = w.anonymous_session_id '
            . 'WHERE p.expires_at <= NOW() OR w.expires_at <= NOW() OR s.expires_at <= NOW()'
        )->fetchColumn();
        $projects = $db->exec(
            'DELETE p FROM projects p WHERE p.expires_at <= NOW() '
            . 'AND NOT EXISTS (SELECT 1 FROM manual_photos m WHERE m.project_id = p.id)'
        );
        $sessions = $db->exec(
            'DELETE s FROM anonymous_sessions s WHERE s.expires_at <= NOW() '
            . 'AND NOT EXISTS (SELECT 1 FROM temporary_workspaces w JOIN projects p ON p.workspace_id = w.id '
            . 'JOIN manual_photos m ON m.project_id = p.id WHERE w.anonymous_session_id = s.id)'
        );
    } else {
        $projects = $db->exec('DELETE FROM projects WHERE expires_at <= NOW()');
        $sessions = $db->exec('DELETE FROM anonymous_sessions WHERE expires_at <= NOW()');
    }
    $usage = $db->exec('DELETE FROM api_usage WHERE occurred_at < DATE_SUB(NOW(), INTERVAL 30 DAY)');
    $activity = $db->exec('DELETE FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)');
    $jobs = $db->exec('DELETE FROM cleanup_jobs WHERE completed_at < DATE_SUB(NOW(), INTERVAL 90 DAY)');
    $budgets = $db->exec('DELETE FROM provider_monthly_usage WHERE month_start < DATE_SUB(CURRENT_DATE(), INTERVAL 12 MONTH)');
    $db->commit();

    printf(
        "Cleanup complete: %d expired projects, %d expired sessions, %d old API logs, %d old activity logs, %d old cleanup records, %d old provider budget rows removed; %d expired legacy projects retained without deletion.\n",
        $projects,
        $sessions,
        $usage,
        $activity,
        $jobs,
        $budgets,
        $legacyExpiredProjects,
    );
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Placefolio cleanup failed: ' . $error->getMessage());
    fwrite(STDERR, "Cleanup failed. Check application logs.\n");
    exit(1);
}
