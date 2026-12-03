<?php
declare(strict_types=1);

namespace Placefolio\Controllers;

use Placefolio\Core\Database;
use Placefolio\Core\RateLimiter;
use Placefolio\Core\Security;
use Placefolio\Core\SessionManager;
use Placefolio\Repositories\ProjectRepository;
use Placefolio\Services\GooglePlacesPhotoClient;
use Placefolio\Services\GooglePlacesPhotoProvider;
use Placefolio\Services\LocationResolver;
use Placefolio\Services\MonthlyPlacesApiQuota;
use Placefolio\Services\ProviderRegistry;
use Placefolio\Services\WikimediaCommonsClient;
use Placefolio\Services\WikimediaCommonsPhotoProvider;
use Throwable;

final class LocationController
{
    private string $providerNotice = '';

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
        $assets = $this->loadPhotoAssets($location);
        $providerNotice = $this->providerNotice;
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
            $assets = $this->loadPhotoAssets($location);
            $providerNotice = $this->providerNotice;
            $csrfToken = Security::csrfToken();
            $pageTitle = 'Galeri lokasi — Placefolio';
            require dirname(__DIR__) . '/Views/gallery.php';
        } catch (Throwable $e) {
            error_log('Placefolio project read error: ' . $e->getMessage());
            $this->home('Proyek sementara tidak dapat dibuka saat ini.', 503);
        }
    }

    private function loadPhotoAssets(array $location): array
    {
        $notices = [];
        $providers = [];
        $googleEnabled = filter_var(Database::env('GOOGLE_PLACES_ENABLED', 'false'), FILTER_VALIDATE_BOOL);
        $commons = null;
        if (!$googleEnabled) {
            $commons = new WikimediaCommonsPhotoProvider(new WikimediaCommonsClient());
            $hasCoordinates = is_numeric($location['latitude'] ?? null) && is_numeric($location['longitude'] ?? null);
            if (!$hasCoordinates || $this->reserveCommonsSearch()) {
                $providers[] = $commons;
            } else {
                $notices[] = 'Batas pencarian Wikimedia Commons per sesi tercapai. Tunggu satu menit sebelum mencoba lagi.';
            }
            $notices[] = 'Google Places tetap nonaktif; pencarian Commons tidak membutuhkan akun, API key, atau billing Google.';
        }

        if ($googleEnabled) {
            $apiKey = Database::env('GOOGLE_PLACES_API_KEY', '') ?? '';
            $monthlyLimit = (int) (Database::env('GOOGLE_PLACES_MONTHLY_API_REQUEST_LIMIT', '0') ?? '0');
            if ($apiKey === '' || $monthlyLimit < 1) {
                $notices[] = 'Integrasi Google Places belum berjalan: atur API key dan batas permintaan bulanan lebih dari nol.';
            } elseif (!Database::configured()) {
                $notices[] = 'Google Places berhenti karena basis data untuk penghitung kuota belum dikonfigurasi.';
            } else {
                try {
                    $db = Database::connection();
                    $quota = new MonthlyPlacesApiQuota($db, min($monthlyLimit, 100000));
                    $maxPhotos = max(1, min(10, (int) (Database::env('GOOGLE_PLACES_MAX_PHOTOS_PER_PLACE', '3') ?? '3')));
                    $google = new GooglePlacesPhotoProvider(
                        new GooglePlacesPhotoClient($apiKey),
                        static fn (): bool => $quota->reserve(),
                        $maxPhotos,
                        true,
                    );
                    $providers[] = $google;
                } catch (Throwable $error) {
                    error_log('Placefolio Places API setup error: ' . $error->getMessage());
                    $notices[] = 'Foto Google belum dapat dimuat karena konfigurasi atau basis data belum siap.';
                }
            }
        }

        $assets = (new ProviderRegistry($providers))->search($location);
        if ($commons instanceof WikimediaCommonsPhotoProvider && in_array($commons, $providers, true) && $commons->notice() !== '') $notices[] = $commons->notice();
        foreach ($providers as $provider) {
            if ($provider instanceof GooglePlacesPhotoProvider && $provider->notice() !== '') $notices[] = $provider->notice();
        }
        $this->providerNotice = implode(' ', array_values(array_unique(array_filter($notices))));
        return $assets;
    }

    private function reserveCommonsSearch(): bool
    {
        SessionManager::start();
        $now = time();
        $history = $_SESSION['commons_search_times'] ?? [];
        if (!is_array($history)) $history = [];
        $history = array_values(array_filter($history, static fn ($time): bool => is_int($time) && $time > $now - 60));
        if (count($history) >= 6) {
            $_SESSION['commons_search_times'] = $history;
            return false;
        }
        $history[] = $now;
        $_SESSION['commons_search_times'] = $history;
        return true;
    }
}
