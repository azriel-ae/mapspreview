<?php
declare(strict_types=1);

namespace Placefolio\Controllers;

use Placefolio\Core\Database;
use Placefolio\Core\RateLimiter;
use Placefolio\Core\Security;
use Placefolio\Core\SessionManager;
use Placefolio\Repositories\ProjectRepository;
use Placefolio\Services\LocationResolver;
use Placefolio\Services\PhotoProviderRegistry;
use Throwable;

final class LocationController
{
    public function home(?string $error = null, int $status = 200, string $mapsUrl = ''): void
    {
        http_response_code($status);
        $csrfToken = Security::csrfToken();
        $pageTitle = 'Placefolio — pencarian lokasi';
        require dirname(__DIR__) . '/Views/home.php';
    }

    public function resolve(): void
    {
        $rawUrl = $_POST['maps_url'] ?? '';
        $submittedUrl = is_string($rawUrl) ? $rawUrl : '';
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            $this->home('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.', 419, $submittedUrl);
            return;
        }
        if (!is_string($rawUrl)) {
            $this->home('Masukkan tautan Google Maps yang valid.', 422);
            return;
        }

        $location = (new LocationResolver())->resolve($rawUrl);
        if (!$location['valid']) {
            $this->home($location['message'], 422, $submittedUrl);
            return;
        }

        $projectId = null;
        $projectExpiresAt = null;
        $persistenceAvailable = false;
        if (Database::configured()) {
            try {
                $db = Database::connection();
                $sessionHash = SessionManager::tokenHash();
                if (!RateLimiter::hit($db, $sessionHash, 'location.resolve')) {
                    $this->home('Batas pencarian tercapai. Coba lagi dalam satu menit.', 429, $submittedUrl);
                    return;
                }
                $projects = new ProjectRepository($db);
                $projectId = $projects->createForSession($sessionHash, $location);
                $storedProject = $projects->findLocation($projectId, $sessionHash);
                if ($storedProject === null) {
                    throw new \RuntimeException('The newly created temporary project could not be read back.');
                }
                $projectExpiresAt = $storedProject['expires_at'] ?? null;
                $persistenceAvailable = true;
            } catch (Throwable $error) {
                error_log('Placefolio project creation failed: ' . $error->getMessage());
                $this->home('Proyek sementara belum dapat disiapkan. Periksa koneksi basis data, lalu coba lagi.', 503, $submittedUrl);
                return;
            }
        }

        $photoProviderStatus = (new PhotoProviderRegistry())->availabilityFor($location);
        $csrfToken = Security::csrfToken();
        $pageTitle = 'Lokasi sementara — Placefolio';
        header('Cache-Control: private, no-store, max-age=0');
        require dirname(__DIR__) . '/Views/gallery.php';
    }

    public function gallery(): void
    {
        $id = $_GET['id'] ?? '';
        if (!is_string($id) || !preg_match('/^[a-f0-9]{32}$/', $id) || !Database::configured()) {
            $this->home('Proyek sementara tidak tersedia di sesi ini.');
            return;
        }
        try {
            $sessionHash = SessionManager::tokenHash();
            $location = (new ProjectRepository(Database::connection()))->findLocation($id, $sessionHash);
            if ($location === null) {
                $this->home('Proyek tidak ditemukan atau sesi ini tidak memiliki akses.', 404);
                return;
            }
            $projectId = $id;
            $projectExpiresAt = $location['expires_at'] ?? null;
            $persistenceAvailable = true;
            $photoProviderStatus = (new PhotoProviderRegistry())->availabilityFor($location);
            $csrfToken = Security::csrfToken();
            $pageTitle = 'Lokasi sementara — Placefolio';
            header('Cache-Control: private, no-store, max-age=0');
            require dirname(__DIR__) . '/Views/gallery.php';
        } catch (Throwable $error) {
            error_log('Placefolio project read failed: ' . $error->getMessage());
            $this->home('Proyek sementara belum dapat dibuka saat ini.', 503);
        }
    }
}
