<?php
declare(strict_types=1);

namespace Placefolio\Core;

final class SessionManager
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $secureSetting = Database::env('APP_SESSION_SECURE');
        $production = strtolower((string) Database::env('APP_ENV', 'local')) === 'production';
        $secure = $production || ($secureSetting === null ? $https : filter_var($secureSetting, FILTER_VALIDATE_BOOL));
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        session_name('placefolio_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
        if (!isset($_SESSION['created_at'])) {
            session_regenerate_id(true);
            $_SESSION['created_at'] = time();
            $_SESSION['anonymous_token'] = bin2hex(random_bytes(32));
        }
        $_SESSION['last_activity'] = time();
    }

    public static function tokenHash(): string
    {
        self::start();
        return hash('sha256', (string) $_SESSION['anonymous_token']);
    }

    public static function lifetimeDays(): int
    {
        return max(1, min(7, (int) (Database::env('SESSION_TTL_DAYS', '7'))));
    }
}
