<?php
declare(strict_types=1);

namespace Placefolio\Controllers;

use Placefolio\Core\Database;
use Placefolio\Core\RateLimiter;
use Placefolio\Core\Security;
use Placefolio\Core\SessionManager;
use Placefolio\Repositories\ManualPhotoRepository;
use Placefolio\Repositories\ProjectRepository;
use Placefolio\Services\LocationResolver;
use Placefolio\Services\ManualPhotoException;
use Placefolio\Services\ManualPhotoStorage;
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
        $manualPhotos = [];
        if (Database::configured()) {
            try {
                $db = Database::connection();
                $sessionHash = SessionManager::tokenHash();
                if (!RateLimiter::hit($db, $sessionHash, 'location.resolve')) {
                    $this->home('Batas pencarian tercapai. Coba lagi dalam satu menit.', 429);
                    return;
                }
                $projectId = (new ProjectRepository($db))->createForSession($sessionHash, $location);
                $manualPhotos = (new ManualPhotoRepository($db))->listForProject($projectId, $sessionHash);
                $persistenceAvailable = true;
            } catch (Throwable $error) {
                error_log('Placefolio persistence error: ' . $error->getMessage());
                $this->home('Penyimpanan sesi belum siap. Periksa konfigurasi basis data, lalu coba lagi.', 503);
                return;
            }
        }
        $csrfToken = Security::csrfToken();
        $uploadMessage = null;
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
            $db = Database::connection();
            $sessionHash = SessionManager::tokenHash();
            $location = (new ProjectRepository($db))->findLocation($id, $sessionHash);
            if ($location === null) {
                $this->home('Proyek tidak ditemukan atau sesi ini tidak memiliki akses.', 404);
                return;
            }
            $projectId = $id;
            $manualPhotos = (new ManualPhotoRepository($db))->listForProject($projectId, $sessionHash);
            $persistenceAvailable = true;
            $csrfToken = Security::csrfToken();
            $uploadMessage = $this->consumeFlashMessage();
            $pageTitle = 'Galeri lokasi — Placefolio';
            require dirname(__DIR__) . '/Views/gallery.php';
        } catch (Throwable $error) {
            error_log('Placefolio project read error: ' . $error->getMessage());
            $this->home('Proyek sementara tidak dapat dibuka saat ini.', 503);
        }
    }

    public function uploadPhoto(): void
    {
        $projectId = $_POST['project_id'] ?? '';
        if (!is_string($projectId) || !preg_match('/^[a-f0-9]{32}$/', $projectId)) {
            $this->home('Proyek tidak tersedia di sesi ini.', 404);
            return;
        }
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            $this->flashMessage('Sesi formulir kedaluwarsa. Muat ulang galeri lalu coba lagi.');
            $this->redirectToGallery($projectId);
        }
        if (($_POST['rights_confirmed'] ?? '') !== '1') {
            $this->flashMessage('Centang konfirmasi bahwa kamu berhak menyimpan foto ini.');
            $this->redirectToGallery($projectId);
        }

        $storage = new ManualPhotoStorage();
        $storedFile = null;
        try {
            if (!Database::configured()) throw new ManualPhotoException('Penyimpanan basis data belum dikonfigurasi.');
            $db = Database::connection();
            $sessionHash = SessionManager::tokenHash();
            $projects = new ProjectRepository($db);
            if ($projects->findLocation($projectId, $sessionHash) === null) {
                $this->home('Proyek tidak ditemukan atau sesi ini tidak memiliki akses.', 404);
                return;
            }
            if (!RateLimiter::hit($db, $sessionHash, 'photo.upload')) {
                throw new ManualPhotoException('Terlalu banyak unggahan. Tunggu satu menit lalu coba lagi.');
            }
            $caption = $this->cleanCaption($_POST['caption'] ?? null);
            $storedFile = $storage->store(is_array($_FILES['photo'] ?? null) ? $_FILES['photo'] : []);
            $originalName = ManualPhotoStorage::safeOriginalName($_FILES['photo']['name'] ?? null);
            (new ManualPhotoRepository($db))->addForProject(
                $projectId,
                $sessionHash,
                $storedFile,
                $originalName,
                $caption,
            );
            $storedFile = null;
            $this->flashMessage('Foto berhasil ditambahkan ke galeri.');
        } catch (ManualPhotoException $error) {
            if (is_array($storedFile) && is_string($storedFile['storage_key'] ?? null)) $storage->delete($storedFile['storage_key']);
            $this->flashMessage($error->getMessage());
        } catch (Throwable $error) {
            if (is_array($storedFile) && is_string($storedFile['storage_key'] ?? null)) $storage->delete($storedFile['storage_key']);
            error_log('Placefolio manual photo upload failed: ' . $error->getMessage());
            $this->flashMessage('Foto belum dapat disimpan. Periksa koneksi database, batas unggah PHP, dan izin folder storage.');
        }
        $this->redirectToGallery($projectId);
    }

    public function deletePhoto(): void
    {
        $projectId = $_POST['project_id'] ?? '';
        $photoId = $_POST['photo_id'] ?? '';
        if (!is_string($projectId) || !preg_match('/^[a-f0-9]{32}$/', $projectId)
            || !is_string($photoId) || !preg_match('/^[a-f0-9]{32}$/', $photoId)) {
            $this->home('Foto tidak ditemukan di galeri ini.', 404);
            return;
        }
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            $this->flashMessage('Sesi formulir kedaluwarsa. Muat ulang galeri lalu coba lagi.');
            $this->redirectToGallery($projectId);
        }

        try {
            if (!Database::configured()) throw new ManualPhotoException('Penyimpanan basis data belum dikonfigurasi.');
            $db = Database::connection();
            $sessionHash = SessionManager::tokenHash();
            if ((new ProjectRepository($db))->findLocation($projectId, $sessionHash) === null) {
                $this->home('Proyek tidak ditemukan atau sesi ini tidak memiliki akses.', 404);
                return;
            }
            if (!RateLimiter::hit($db, $sessionHash, 'photo.delete')) {
                throw new ManualPhotoException('Terlalu banyak permintaan. Tunggu satu menit lalu coba lagi.');
            }
            $removed = (new ManualPhotoRepository($db))->deleteForProject($photoId, $projectId, $sessionHash);
            if ($removed === null) throw new ManualPhotoException('Foto tidak ditemukan di galeri ini.');
            if (!(new ManualPhotoStorage())->delete((string) $removed['storage_key'])) {
                error_log('Placefolio orphaned manual photo file after DB delete.');
            }
            $this->flashMessage('Foto dihapus dari galeri.');
        } catch (ManualPhotoException $error) {
            $this->flashMessage($error->getMessage());
        } catch (Throwable $error) {
            error_log('Placefolio manual photo delete failed: ' . $error->getMessage());
            $this->flashMessage('Foto belum dapat dihapus. Coba lagi nanti.');
        }
        $this->redirectToGallery($projectId);
    }

    public function servePhoto(): void
    {
        $photoId = $_GET['id'] ?? '';
        if (!is_string($photoId) || !preg_match('/^[a-f0-9]{32}$/', $photoId) || !Database::configured()) {
            $this->notFound();
            return;
        }
        try {
            $photo = (new ManualPhotoRepository(Database::connection()))->findForSession($photoId, SessionManager::tokenHash());
            if ($photo === null) {
                $this->notFound();
                return;
            }
            $storage = new ManualPhotoStorage();
            $path = $storage->pathFor((string) $photo['storage_key']);
            $mime = (string) ($photo['mime_type'] ?? '');
            if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || !is_file($path) || !is_readable($path)) {
                $this->notFound();
                return;
            }
            $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime];
            header('Content-Type: ' . $mime);
            header('Content-Length: ' . (string) filesize($path));
            header('Cache-Control: private, no-store');
            header('Content-Disposition: ' . (($_GET['download'] ?? '') === '1' ? 'attachment' : 'inline') . '; filename="placefolio-photo.' . $extension . '"');
            readfile($path);
        } catch (Throwable $error) {
            error_log('Placefolio manual photo read failed: ' . $error->getMessage());
            $this->notFound();
        }
    }

    private function cleanCaption(mixed $caption): ?string
    {
        if (!is_string($caption)) return null;
        $caption = mb_scrub($caption, 'UTF-8');
        $caption = trim(preg_replace('/\s+/u', ' ', $caption) ?? '');
        if ($caption === '') return null;
        if (mb_strlen($caption, 'UTF-8') > 180) {
            throw new ManualPhotoException('Keterangan foto maksimal 180 karakter.');
        }
        return $caption;
    }

    private function flashMessage(string $message): void
    {
        SessionManager::start();
        $_SESSION['gallery_flash_message'] = $message;
    }

    private function consumeFlashMessage(): ?string
    {
        SessionManager::start();
        $message = $_SESSION['gallery_flash_message'] ?? null;
        unset($_SESSION['gallery_flash_message']);
        return is_string($message) ? $message : null;
    }

    private function redirectToGallery(string $projectId): never
    {
        header('Location: /gallery?id=' . rawurlencode($projectId), true, 303);
        exit;
    }

    private function notFound(): void
    {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: no-store');
        echo 'Foto tidak ditemukan.';
    }
}
