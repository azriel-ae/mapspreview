<?php
declare(strict_types=1);

namespace Placefolio\Core;

use PDO;
use RuntimeException;

final class Database
{
    private static ?PDO $connection = null;

    public static function configured(): bool
    {
        if (self::env('DATABASE_URL') !== null) {
            return true;
        }
        return (bool) self::env('DB_NAME') && (bool) self::env('DB_USER');
    }

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }
        if (!self::configured()) {
            throw new RuntimeException('Database is not configured.');
        }

        self::assertTestDatabaseTarget();
        [$dsn, $username, $password, $options] = self::connectionSettings();
        $connection = new PDO($dsn, $username, $password, $options);
        self::assertTestDatabase($connection);
        self::$connection = $connection;
        return self::$connection;
    }

    private static function assertTestDatabaseTarget(): void
    {
        if (self::env('APP_ENV') !== 'test') return;

        $url = self::env('DATABASE_URL');
        if ($url !== null) {
            $parts = @parse_url($url);
            $database = is_array($parts)
                ? rawurldecode(ltrim((string) ($parts['path'] ?? ''), '/'))
                : '';
        } else {
            $database = self::env('DB_NAME', '');
        }
        if ($database !== 'placefolio_test') {
            throw new RuntimeException('Refusing APP_ENV=test connection: effective database must be placefolio_test.');
        }
    }

    private static function assertTestDatabase(PDO $connection): void
    {
        if (self::env('APP_ENV') !== 'test') return;
        if ((string) $connection->query('SELECT DATABASE()')->fetchColumn() !== 'placefolio_test') {
            throw new RuntimeException('Refusing APP_ENV=test connection: connected database is not placefolio_test.');
        }
    }

    /** @return array{0:string,1:string,2:string,3:array<int,mixed>} */
    private static function connectionSettings(): array
    {
        $url = self::env('DATABASE_URL');
        $query = [];
        if ($url !== null) {
            $parts = @parse_url($url);
            if (!is_array($parts) || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['mysql', 'mariadb'], true)) {
                throw new RuntimeException('DATABASE_URL must be a valid mysql:// or mariadb:// URL.');
            }
            $rawQuery = [];
            if (isset($parts['query'])) parse_str((string) $parts['query'], $rawQuery);
            foreach ($rawQuery as $key => $value) {
                $normalizedKey = strtolower(str_replace('_', '-', (string) $key));
                $query[$normalizedKey] = $value;
            }
            $unsupported = array_diff(array_keys($query), ['charset', 'ssl-ca', 'ssl-mode']);
            if ($unsupported !== []) {
                throw new RuntimeException('DATABASE_URL contains an unsupported option; use DB_SSL_CA for TLS configuration.');
            }

            $host = (string) ($parts['host'] ?? '');
            $port = (int) ($parts['port'] ?? 3306);
            $database = rawurldecode(ltrim((string) ($parts['path'] ?? ''), '/'));
            $username = rawurldecode((string) ($parts['user'] ?? ''));
            $password = rawurldecode((string) ($parts['pass'] ?? ''));
            $charset = (string) ($query['charset'] ?? self::env('DB_CHARSET', 'utf8mb4'));
            $dsn = self::mysqlDsn($host, $port, $database, $charset);
            if ($username === '') {
                throw new RuntimeException('DATABASE_URL must include a database username.');
            }
            $sslCa = (string) ($query['ssl-ca'] ?? self::env('DB_SSL_CA', ''));
            $sslMode = strtolower((string) ($query['ssl-mode'] ?? ''));
        } else {
            $host = (string) self::env('DB_HOST', '127.0.0.1');
            $port = (int) self::env('DB_PORT', '3306');
            $database = (string) self::env('DB_NAME', '');
            $username = (string) self::env('DB_USER', '');
            $password = (string) self::env('DB_PASSWORD', '');
            $charset = (string) self::env('DB_CHARSET', 'utf8mb4');
            $dsn = self::mysqlDsn($host, $port, $database, $charset);
            $sslCa = (string) self::env('DB_SSL_CA', '');
            $sslMode = '';
        }

        if (!in_array($sslMode, ['', 'disabled', 'required', 'verify-ca', 'verify-identity'], true)) {
            throw new RuntimeException('DATABASE_URL specifies an unsupported MySQL TLS mode.');
        }
        if ($sslMode !== '' && $sslMode !== 'disabled' && $sslCa === '') {
            throw new RuntimeException('MySQL TLS is requested but no CA file is configured; set DB_SSL_CA.');
        }
        if ($sslMode === 'disabled') $sslCa = '';

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
            PDO::ATTR_TIMEOUT => 5,
        ];
        if ($sslCa !== '') {
            $caAttribute = 'PDO::MYSQL_ATTR_SSL_CA';
            if (!defined($caAttribute)) {
                throw new RuntimeException('The PDO MySQL driver does not support configured TLS options.');
            }
            $options[constant($caAttribute)] = $sslCa;
            $verifyAttribute = 'PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT';
            if (defined($verifyAttribute)) {
                $verifySetting = self::env('DB_SSL_VERIFY_SERVER_CERT');
                $verify = in_array($sslMode, ['verify-ca', 'verify-identity'], true)
                    || ($verifySetting === null ? true : filter_var($verifySetting, FILTER_VALIDATE_BOOL));
                $options[constant($verifyAttribute)] = $verify;
            }
        }

        return [$dsn, $username, $password, $options];
    }

    private static function mysqlDsn(string $host, int $port, string $database, string $charset): string
    {
        if (!preg_match('/^[A-Za-z0-9._:-]+$/', $host)
            || $port < 1 || $port > 65535
            || !preg_match('/^[A-Za-z0-9_$-]+$/', $database)
            || !preg_match('/^[A-Za-z0-9_]+$/', $charset)) {
            throw new RuntimeException('MySQL connection settings contain an invalid host, port, database, or charset.');
        }
        return "mysql:host={$host};port={$port};dbname={$database};charset={$charset}";
    }

    public static function env(string $key, ?string $default = null): ?string
    {
        static $loaded = false;
        static $values = [];
        if (!$loaded) {
            $loaded = true;
            $file = dirname(__DIR__, 2) . '/.env';
            if (is_file($file) && is_readable($file)) {
                foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                    $line = trim($line);
                    if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                        continue;
                    }
                    [$name, $value] = explode('=', $line, 2);
                    $name = trim($name);
                    $value = trim($value);
                    if ($name !== '' && preg_match('/^[A-Z][A-Z0-9_]*$/', $name)) {
                        $values[$name] = trim($value, " \t\n\r\0\x0B\"'");
                    }
                }
            }
        }

        $value = $_ENV[$key] ?? $_SERVER[$key] ?? false;
        if ($value === false) $value = getenv($key);
        if ($value === false || $value === null) $value = $values[$key] ?? null;
        return $value === null || $value === '' ? $default : (string) $value;
    }
}
