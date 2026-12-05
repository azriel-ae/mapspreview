<?php
declare(strict_types=1);

use Placefolio\Core\Database;

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This command can only be run from the CLI.\n");
    exit(2);
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'Placefolio\\';
    if (!str_starts_with($class, $prefix)) return;
    $file = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) require $file;
});

$schemaPath = dirname(__DIR__) . '/database/schema.sql';
$schema = is_readable($schemaPath) ? file_get_contents($schemaPath) : false;
if ($schema === false) {
    fwrite(STDERR, "Could not read database/schema.sql.\n");
    exit(2);
}

$statements = array_values(array_filter(array_map('trim', explode(';', $schema)), static fn (string $sql): bool => $sql !== ''));
if ($statements === []) {
    fwrite(STDERR, "database/schema.sql contains no statements.\n");
    exit(2);
}
foreach ($statements as $sql) {
    if (!preg_match('/^CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS\b/i', $sql)) {
        fwrite(STDERR, "Refusing schema bootstrap: only CREATE TABLE IF NOT EXISTS statements are accepted.\n");
        exit(2);
    }
}

if (in_array('--check', $argv, true)) {
    echo 'PASS: validated ' . count($statements) . " idempotent table definitions; no ALTER or DROP operations.\n";
    exit(0);
}
if (!Database::configured()) {
    fwrite(STDERR, "Database is not configured; set DATABASE_URL or DB_NAME and DB_USER.\n");
    exit(2);
}

try {
    $pdo = Database::connection();
    foreach ($statements as $sql) $pdo->exec($sql);
    echo 'Schema bootstrap complete (' . count($statements) . " create-if-missing table definitions checked). Existing tables and data were not modified.\n";
} catch (Throwable $error) {
    error_log('Placefolio schema bootstrap failed: ' . $error->getMessage());
    fwrite(STDERR, "Schema bootstrap failed; check database availability and credentials in the server logs.\n");
    exit(1);
}
