<?php
declare(strict_types=1);

namespace Placefolio\Controllers;

use Placefolio\Core\Database;
use Placefolio\Core\RateLimiter;
use Placefolio\Core\Security;
use Placefolio\Core\SessionManager;
use Placefolio\Repositories\ProjectRepository;
use Placefolio\Services\LocationResolver;
use Placefolio\Services\ProviderRegistry;
use Throwable;

final class LocationController
{
    public function home(?string $error = null, int $status = 200): void
    {
        http_response_code($status);
        $csrfToken = Security::csrfToken();
        $pageTitle = 'Placefolio — lokasi, dikurasi dengan sadar';
        require dirname(__DIR__) . '/Views/home.php';
    }

    public function resolve(): void
    {
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            $this->home('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.', 419);
            return;
        }
        $rawUrl = $_POST['maps_url'] ?? '';
        if (!is_string($rawUrl)) {
            $this->home('Tautan tidak valid.', 422);
            return;
        }
        $location = (new LocationResolver())->resolve($rawUrl);
        if (!$location['valid']) {
            $this->home($location['message'], 422);
            return;
        }

        $projectId = null;
        $persistenceAvailable = false;
        if (Database::configured()) {
            try {
                $db = Database::connection();
                if (!RateLimiter::hit($db, SessionManager::tokenHash(), 'location.resolve')) {
                    $this->home('Batas pencarian tercapai. Coba lagi dalam satu menit.', 429);
                    return;
                }
                $projectId = (new ProjectRepository($db))->createForSession(SessionManager::tokenHash(), $location);
                $persistenceAvailable = true;
            } catch (Throwable $e) {
                error_log('Placefolio persistence error: ' . $e->getMessage());
                $this->home('Penyimpanan sesi belum siap. Periksa konfigurasi basis data, lalu coba lagi.', 503);
                return;
            }
        }
        $providerRegistry = new ProviderRegistry();
        $assets = $providerRegistry->search($location);
        $csrfToken = Security::csrfToken();
        $pageTitle = 'Galeri lokasi — Placefolio';
        require dirname(__DIR__) . '/Views/gallery.php';
    }

    public function gallery(): void
    {
        $id = $_GET['id'] ?? '';
        if (!is_string($id) || !preg_match('/^[a-f0-9]{32}$/', $id) || !Database::configured()) {
            $this->home('Proyek tidak tersedia di sesi ini.');
            return;
        }
        try {
            $location = (new ProjectRepository(Database::connection()))->findLocation($id, SessionManager::tokenHash());
            if ($location === null) {
                $this->home('Proyek tidak ditemukan atau sesi ini tidak memiliki akses.', 404);
                return;
            }
            $projectId = $id;
            $persistenceAvailable = true;
            $providerRegistry = new ProviderRegistry();
            $assets = $providerRegistry->search($location);
            $csrfToken = Security::csrfToken();
            $pageTitle = 'Galeri lokasi — Placefolio';
            require dirname(__DIR__) . '/Views/gallery.php';
        } catch (Throwable $e) {
            error_log('Placefolio project read error: ' . $e->getMessage());
            $this->home('Proyek sementara tidak dapat dibuka saat ini.', 503);
        }
    }
}
