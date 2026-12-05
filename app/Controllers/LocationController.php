<?php
declare(strict_types=1);

namespace Placefolio\Controllers;

use Placefolio\Core\Database;
use Placefolio\Core\RateLimiter;
use Placefolio\Core\Security;
use Placefolio\Core\SessionManager;
use Placefolio\Repositories\ProjectRepository;
use Placefolio\Services\GooglePlacesPhotoException;
use Placefolio\Services\GooglePlacesPhotoProvider;
use Placefolio\Services\LocationResolver;
use Throwable;

final class LocationController
{
    public function home(?string $error = null, int $status = 200, string $mapsUrl = ''): void
    {
        http_response_code($status);
        $csrfToken = Security::csrfToken();
        $pageTitle = 'Placefolio — foto berdasarkan lokasi';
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

        $csrfToken = Security::csrfToken();
        $googleProviderStatus = GooglePlacesPhotoProvider::readiness();
        $pageTitle = 'Galeri lokasi — Placefolio';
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
            $csrfToken = Security::csrfToken();
            $googleProviderStatus = GooglePlacesPhotoProvider::readiness();
            $pageTitle = 'Galeri lokasi — Placefolio';
            header('Cache-Control: private, no-store, max-age=0');
            require dirname(__DIR__) . '/Views/gallery.php';
        } catch (Throwable $error) {
            error_log('Placefolio project read failed: ' . $error->getMessage());
            $this->home('Proyek sementara belum dapat dibuka saat ini.', 503);
        }
    }

    /** Return only transient, display-permitted Places API results; this endpoint never stores photos. */
    public function mapsPhotos(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: private, no-store, max-age=0');
        header('Pragma: no-cache');
        if (!Security::verifyCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            $this->jsonError('Sesi formulir kedaluwarsa. Muat ulang halaman.', 419);
            return;
        }
        $projectId = $_POST['project_id'] ?? '';
        if (!is_string($projectId) || !preg_match('/^[a-f0-9]{32}$/', $projectId) || !Database::configured()) {
            $this->jsonError('Proyek sementara tidak tersedia di sesi ini.', 404);
            return;
        }
        try {
            $db = Database::connection();
            $sessionHash = SessionManager::tokenHash();
            $location = (new ProjectRepository($db))->findLocation($projectId, $sessionHash);
            if ($location === null) {
                $this->jsonError('Proyek tidak ditemukan atau sesi ini tidak memiliki akses.', 404);
                return;
            }
            $readiness = GooglePlacesPhotoProvider::readiness();
            if (!$readiness['enabled']) {
                $this->jsonError('Penyedia foto Google nonaktif. Pemilik aplikasi harus mengatur integrasi terlebih dahulu.', 503);
                return;
            }
            $placeId = $location['place_id'] ?? null;
            if (!is_string($placeId) || $placeId === '') {
                $this->jsonError('Tautan ini tidak memuat Place ID. Tidak ada permintaan foto yang dikirim.', 422);
                return;
            }
            if (!RateLimiter::hit($db, $sessionHash, 'google.photos')) {
                $this->jsonError('Batas permintaan foto tercapai. Coba lagi nanti.', 429);
                return;
            }
            $photos = (new GooglePlacesPhotoProvider($db))->retrieve($placeId, $readiness['max_photos']);
            echo json_encode([
                'status' => 'ok',
                'photos' => $photos,
                'notice' => 'Foto terkait lokasi dari Places API. Hasil tidak dijamin khusus foto ulasan pelanggan; foto hanya ditampilkan sementara dan tidak memenuhi syarat simpan atau unduh di Placefolio.',
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (GooglePlacesPhotoException $error) {
            $status = $error->getCode() === 429 ? 429 : 502;
            $this->jsonError($error->getMessage(), $status);
        } catch (Throwable $error) {
            error_log('Placefolio Google photo request failed: ' . $error->getMessage());
            $this->jsonError('Foto Places API belum tersedia. Periksa konfigurasi dan log server.', 502);
        }
    }

    private function jsonError(string $message, int $status): void
    {
        http_response_code($status);
        echo json_encode(['status' => 'error', 'message' => $message], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
