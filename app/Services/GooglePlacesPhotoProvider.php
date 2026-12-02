<?php
declare(strict_types=1);

namespace Placefolio\Services;

final class GooglePlacesPhotoProvider implements PhotoSourceProvider
{
    private string $lastNotice = '';

    /** @param callable():bool $reserveApiRequest Reserve one app-local monthly Places API request before calling Google. */
    public function __construct(
        private readonly GooglePlacesPhotoClient $client,
        private $reserveApiRequest,
        private readonly int $maxPhotos = 3,
        private readonly bool $enabled = true,
    ) {}

    public function code(): string { return 'google_places'; }
    public function displayName(): string { return 'Google Maps'; }
    public function notice(): string { return $this->lastNotice; }

    public function search(array $location): array
    {
        $this->lastNotice = '';
        if (!$this->enabled) {
            $this->lastNotice = 'Sumber Google Places belum diaktifkan. Atur API key, billing, dan batas permintaan terlebih dahulu.';
            return [];
        }
        $placeId = $location['place_id'] ?? null;
        if (!is_string($placeId) || !preg_match('/^[A-Za-z0-9_-]{5,255}$/', $placeId)) {
            $this->lastNotice = 'Tautan ini tidak memuat Place ID yang dapat dipakai untuk meminta foto melalui API resmi.';
            return [];
        }
        try {
            if (!is_callable($this->reserveApiRequest) || !($this->reserveApiRequest)()) {
                $this->lastNotice = 'Batas permintaan API bulanan lokal tercapai; tidak ada permintaan Google tambahan yang dikirim.';
                return [];
            }
            $photos = $this->client->fetchPhotos($placeId);
            if ($photos === null) {
                $this->lastNotice = 'Google Places API tidak dapat dihubungi atau menolak permintaan. Periksa API key, billing, dan aktivasi Places API.';
                return [];
            }
            if ($photos === []) {
                $this->lastNotice = 'Google Places API tidak mengembalikan foto untuk Place ID ini.';
                return [];
            }
            $assets = [];
            $max = max(1, min(10, $this->maxPhotos));
            foreach ($photos as $photo) {
                if (count($assets) >= $max) break;
                if (!is_array($photo) || !is_string($photo['name'] ?? null)) continue;
                if (!is_callable($this->reserveApiRequest) || !($this->reserveApiRequest)()) {
                    $this->lastNotice = 'Batas permintaan API bulanan lokal tercapai; tidak ada permintaan Google tambahan yang dikirim.';
                    break;
                }
                $photoUri = $this->client->fetchPhotoUri($photo['name']);
                if ($photoUri === null) continue;
                $authors = [];
                foreach (($photo['authorAttributions'] ?? []) as $author) {
                    if (!is_array($author) || !is_string($author['displayName'] ?? null)) continue;
                    $authors[] = [
                        'display_name' => mb_substr($author['displayName'], 0, 200, 'UTF-8'),
                        'uri' => $this->safeAuthorUri($author['uri'] ?? null),
                        'photo_uri' => $this->safeImageUri($author['photoUri'] ?? null),
                    ];
                }
                $assets[] = [
                    'source' => 'Google Maps',
                    'source_reference' => 'Google Places API photo resource',
                    'preview_url' => $photoUri,
                    'attribution' => 'Google Maps',
                    'author_attributions' => $authors,
                    'permission_status' => 'restricted',
                    'download_eligible' => false,
                ];
            }
            if ($assets !== []) {
                $this->lastNotice = 'Foto ditayangkan dari Google Places API dengan atribusi. Foto Google tidak disimpan atau disediakan untuk diunduh.';
            } elseif ($this->lastNotice === '') {
                $this->lastNotice = 'Belum ada foto yang dapat ditampilkan dari respons API.';
            }
            return $assets;
        } catch (\Throwable $error) {
            error_log('Placefolio Google Places provider failed: ' . $error->getMessage());
            $this->lastNotice = 'Foto belum dapat dimuat. Coba lagi nanti; kunci API dan detail internal tidak ditampilkan.';
            return [];
        }
    }

    private function safeAuthorUri(mixed $uri): ?string
    {
        if (!is_string($uri) || strlen($uri) > 2048) return null;
        if (str_starts_with($uri, '//')) $uri = 'https:' . $uri;
        $parts = parse_url($uri);
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (($parts['scheme'] ?? '') !== 'https' || !in_array($host, ['maps.google.com', 'www.google.com'], true)) return null;
        return $uri;
    }

    private function safeImageUri(mixed $uri): ?string
    {
        if (!is_string($uri) || strlen($uri) > 4096) return null;
        if (str_starts_with($uri, '//')) $uri = 'https:' . $uri;
        $parts = parse_url($uri);
        $host = strtolower((string) ($parts['host'] ?? ''));
        return ($parts['scheme'] ?? '') === 'https' && preg_match('/^[a-z0-9.-]+\.googleusercontent\.com$/', $host) ? $uri : null;
    }
}
