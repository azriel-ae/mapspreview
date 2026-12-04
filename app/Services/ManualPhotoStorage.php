<?php
declare(strict_types=1);

namespace Placefolio\Services;

final class ManualPhotoStorage
{
    public const MAX_FILE_BYTES = 8_388_608;
    public const MAX_IMAGE_PIXELS = 24_000_000;

    private readonly string $directory;

    public function __construct(?string $directory = null)
    {
        $this->directory = $directory ?? dirname(__DIR__, 2) . '/storage/manual-photos';
    }

    /** @return array{storage_key:string, mime_type:string, byte_size:int, width:int, height:int} */
    public function store(array $upload): array
    {
        $error = $upload['error'] ?? UPLOAD_ERR_NO_FILE;
        if (!is_int($error) || $error !== UPLOAD_ERR_OK) {
            throw new ManualPhotoException(match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file melewati batas unggah 8 MB.',
                UPLOAD_ERR_NO_FILE => 'Pilih foto yang akan diunggah.',
                default => 'Unggahan gagal. Coba pilih file foto lagi.',
            });
        }
        $temporaryPath = $upload['tmp_name'] ?? null;
        if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
            throw new ManualPhotoException('File unggahan tidak dapat diverifikasi. Coba lagi melalui formulir galeri.');
        }

        $image = self::inspect($temporaryPath);
        $this->ensureDirectory();
        $storageKey = bin2hex(random_bytes(16)) . '.' . $image['extension'];
        $destination = $this->pathFor($storageKey);
        if (!move_uploaded_file($temporaryPath, $destination)) {
            throw new ManualPhotoException('Foto belum dapat disimpan. Periksa izin folder storage.');
        }
        @chmod($destination, 0640);

        return [
            'storage_key' => $storageKey,
            'mime_type' => $image['mime_type'],
            'byte_size' => $image['byte_size'],
            'width' => $image['width'],
            'height' => $image['height'],
        ];
    }

    /** Validate actual file bytes rather than trusting the browser-provided extension or MIME type. */
    public static function inspect(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new ManualPhotoException('File foto tidak dapat dibaca.');
        }
        $size = filesize($path);
        if ($size === false || $size < 1 || $size > self::MAX_FILE_BYTES) {
            throw new ManualPhotoException('Ukuran foto maksimal 8 MB.');
        }
        $imageInfo = @getimagesize($path);
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($path);
        $allowed = [
            'image/jpeg' => ['extension' => 'jpg', 'image_type' => IMAGETYPE_JPEG],
            'image/png' => ['extension' => 'png', 'image_type' => IMAGETYPE_PNG],
            'image/webp' => ['extension' => 'webp', 'image_type' => IMAGETYPE_WEBP],
        ];
        if (!is_array($imageInfo) || !is_string($mime) || !isset($allowed[$mime]) || ($imageInfo[2] ?? null) !== $allowed[$mime]['image_type']) {
            throw new ManualPhotoException('Format tidak didukung. Unggah foto JPG, PNG, atau WebP.');
        }
        $width = (int) ($imageInfo[0] ?? 0);
        $height = (int) ($imageInfo[1] ?? 0);
        if ($width < 1 || $height < 1 || $width > 12000 || $height > 12000 || $width > intdiv(self::MAX_IMAGE_PIXELS, $height)) {
            throw new ManualPhotoException('Resolusi foto terlalu besar untuk diproses.');
        }

        return [
            'extension' => $allowed[$mime]['extension'],
            'mime_type' => $mime,
            'byte_size' => (int) $size,
            'width' => $width,
            'height' => $height,
        ];
    }

    public static function safeOriginalName(mixed $name): string
    {
        if (!is_string($name) || $name === '') return 'Foto unggahan';
        $name = basename(str_replace('\\', '/', $name));
        $name = mb_scrub($name, 'UTF-8');
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?? '';
        $name = trim($name);
        return $name === '' ? 'Foto unggahan' : mb_substr($name, 0, 255, 'UTF-8');
    }

    public function pathFor(string $storageKey): string
    {
        if (!preg_match('/^[a-f0-9]{32}\.(?:jpg|png|webp)$/', $storageKey)) {
            throw new ManualPhotoException('Kunci foto tidak valid.');
        }
        return $this->directory . DIRECTORY_SEPARATOR . $storageKey;
    }

    public function delete(string $storageKey): bool
    {
        try {
            $path = $this->pathFor($storageKey);
        } catch (ManualPhotoException) {
            return false;
        }
        return !is_file($path) || @unlink($path);
    }

    private function ensureDirectory(): void
    {
        if (is_link($this->directory)) {
            throw new ManualPhotoException('Folder penyimpanan foto tidak aman.');
        }
        if (!is_dir($this->directory) && !@mkdir($this->directory, 0750, true) && !is_dir($this->directory)) {
            throw new ManualPhotoException('Folder penyimpanan foto tidak dapat dibuat. Periksa izin folder storage.');
        }
        if (!is_writable($this->directory) || is_link($this->directory)) {
            throw new ManualPhotoException('Folder storage/manual-photos harus dapat ditulis PHP dan tidak boleh berupa symbolic link.');
        }
    }
}
