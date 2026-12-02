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

        $host = self::env('DB_HOST', '127.0.0.1');
        $port = self::env('DB_PORT', '3306');
        $name = self::env('DB_NAME');
        $charset = self::env('DB_CHARSET', 'utf8mb4');
        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset={$charset}";
        self::$connection = new PDO($dsn, self::env('DB_USER'), self::env('DB_PASSWORD', ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);
        return self::$connection;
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
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key) ?: ($values[$key] ?? null);
        return $value === null || $value === '' ? $default : (string) $value;
    }
}
