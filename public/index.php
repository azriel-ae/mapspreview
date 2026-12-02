<?php
declare(strict_types=1);

use Placefolio\Controllers\LocationController;
use Placefolio\Core\Security;
use Placefolio\Core\SessionManager;

if (PHP_SAPI === 'cli-server') {
    $requestedPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $documentRoot = realpath(__DIR__);
    $staticFile = realpath(__DIR__ . $requestedPath);
    if ($documentRoot !== false && $staticFile !== false
        && str_starts_with($staticFile, $documentRoot . DIRECTORY_SEPARATOR)
        && is_file($staticFile)) {
        return false;
    }
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'Placefolio\\';
    if (!str_starts_with($class, $prefix)) return;
    $path = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($path)) require $path;
});

Security::headers();
SessionManager::start();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$controller = new LocationController();

try {
    if ($method === 'GET' && $path === '/') {
        $controller->home();
        return;
    }
    if ($method === 'POST' && $path === '/resolve') {
        $controller->resolve();
        return;
    }
    if ($method === 'GET' && $path === '/gallery') {
        $controller->gallery();
        return;
    }
    if ($method === 'GET' && $path === '/terms') {
        require dirname(__DIR__) . '/app/Views/terms.php';
        return;
    }
    if ($method === 'GET' && $path === '/privacy') {
        require dirname(__DIR__) . '/app/Views/privacy.php';
        return;
    }
    if ($method !== 'GET' && $method !== 'POST') {
        header('Allow: GET, POST');
        http_response_code(405);
    } else {
        http_response_code(404);
    }
    $status = http_response_code();
    $message = $status === 405 ? 'Metode permintaan tidak diizinkan.' : 'Halaman tidak ditemukan.';
    require dirname(__DIR__) . '/app/Views/error.php';
} catch (Throwable $error) {
    error_log('Placefolio request error: ' . $error->getMessage());
    http_response_code(500);
    $status = 500;
    $message = 'Permintaan belum dapat diproses. Coba lagi nanti.';
    require dirname(__DIR__) . '/app/Views/error.php';
}
