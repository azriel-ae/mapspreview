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
    fwrite(STDERR, "Database is not configured; project report was not run.\n");
    exit(2);
}

try {
    $db = Placefolio\Core\Database::connection();
    $dbName = (string) $db->query('SELECT DATABASE()')->fetchColumn();
    $projects = $db->query(
        'SELECT COUNT(*) AS total, SUM(expires_at > NOW()) AS active, SUM(expires_at <= NOW()) AS expired, '
        . 'MIN(expires_at) AS next_expiry FROM projects'
    )->fetch(PDO::FETCH_ASSOC) ?: [];
    $sessions = (int) $db->query('SELECT COUNT(*) FROM anonymous_sessions WHERE expires_at > NOW()')->fetchColumn();
    $workspaceCount = (int) $db->query('SELECT COUNT(*) FROM temporary_workspaces WHERE expires_at > NOW()')->fetchColumn();
    $tableBytes = 0;
    $tableCount = 0;
    $sizes = $db->prepare('SELECT COUNT(*), COALESCE(SUM(data_length + index_length), 0) FROM information_schema.tables WHERE table_schema = :schema');
    $sizes->execute(['schema' => $dbName]);
    [$tableCount, $tableBytes] = $sizes->fetch(PDO::FETCH_NUM) ?: [0, 0];
    $month = (new DateTimeImmutable('now'))->format('Y-m-01');
    $requestStmt = $db->prepare('SELECT COALESCE(SUM(requests_reserved), 0) FROM provider_monthly_usage WHERE month_start = :month');
    $requestStmt->execute(['month' => $month]);
    $providerRequests = (int) $requestStmt->fetchColumn();

    $tableCheck = $db->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = :schema AND table_name = :table');
    $tableCheck->execute(['schema' => $dbName, 'table' => 'manual_photos']);
    $legacyRows = 0;
    $legacyExpired = 0;
    if ((int) $tableCheck->fetchColumn() > 0) {
        $legacyRows = (int) $db->query('SELECT COUNT(*) FROM manual_photos')->fetchColumn();
        $legacyExpired = (int) $db->query(
            'SELECT COUNT(DISTINCT p.id) FROM projects p JOIN manual_photos m ON m.project_id = p.id '
            . 'JOIN temporary_workspaces w ON w.id = p.workspace_id JOIN anonymous_sessions s ON s.id = w.anonymous_session_id '
            . 'WHERE p.expires_at <= NOW() OR w.expires_at <= NOW() OR s.expires_at <= NOW()'
        )->fetchColumn();
    }

    $legacyDirectory = dirname(__DIR__) . '/storage/manual-photos';
    $legacyFileCount = 0;
    $legacyFileBytes = 0;
    if (is_dir($legacyDirectory) && !is_link($legacyDirectory)) {
        foreach (new DirectoryIterator($legacyDirectory) as $entry) {
            if ($entry->isDot() || $entry->isLink() || !$entry->isFile()) continue;
            $legacyFileCount++;
            $legacyFileBytes += $entry->getSize();
        }
    }

    printf("Placefolio temporary-project report (read-only)\n");
    printf("Database %s: %d tables, %s estimated data+index bytes\n", $dbName, (int) $tableCount, number_format((int) $tableBytes));
    printf("Projects: %d total, %d active, %d expired; earliest expiry %s\n", (int) ($projects['total'] ?? 0), (int) ($projects['active'] ?? 0), (int) ($projects['expired'] ?? 0), $projects['next_expiry'] ?? 'none');
    printf("Active anonymous sessions/workspaces: %d / %d\n", $sessions, $workspaceCount);
    printf("Provider requests reserved this month: %d (application request counter, not a currency spend cap)\n", $providerRequests);
    printf("Legacy manual-photo data detected, untouched by this report: %d database rows; %d expired projects retained by cleanup\n", $legacyRows, $legacyExpired);
    printf("Legacy private directory files, untouched by this report: %d, %s bytes\n", $legacyFileCount, number_format($legacyFileBytes));
} catch (Throwable $error) {
    error_log('Placefolio project report failed: ' . $error->getMessage());
    fwrite(STDERR, "Project report failed. Check application logs and database access.\n");
    exit(1);
}
