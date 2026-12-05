<?php
declare(strict_types=1);

namespace Placefolio\Services;

use Closure;
use PDO;
use Throwable;
use Placefolio\Core\Database;

/**
 * On-demand Places API (New) photo adapter. It never persists photo bytes or resource names.
 * The default transport is HTTPS-only to fixed Google API hosts; tests may inject a mock transport.
 */
final class GooglePlacesPhotoProvider
{
    private const PROVIDER_CODE = 'google_places_new';
    private const MAX_RESPONSE_BYTES = 2_097_152;

    /** @param Closure(string, array<string,string>):array{status:int,body:string}|null $transport */
    public function __construct(
        private readonly PDO $db,
        private readonly ?Closure $transport = null,
    ) {}

    /** @return array{enabled:bool,reasons:list<string>,request_limit:int,max_photos:int} */
    public static function readiness(): array
    {
        $reasons = [];
        if (!filter_var(Database::env('GOOGLE_PLACES_ENABLED', 'false'), FILTER_VALIDATE_BOOL)) {
            $reasons[] = 'GOOGLE_PLACES_ENABLED harus diaktifkan operator.';
        }
        if (!filter_var(Database::env('GOOGLE_PLACES_OWNER_APPROVED', 'false'), FILTER_VALIDATE_BOOL)) {
            $reasons[] = 'Persetujuan pemilik aplikasi belum dicatat.';
        }
        if (trim((string) Database::env('GOOGLE_PLACES_API_KEY', '')) === '') {
            $reasons[] = 'API key operator belum dikonfigurasi.';
        }
        $requestLimit = max(0, (int) Database::env('GOOGLE_PLACES_MONTHLY_REQUEST_LIMIT', '0'));
        if ($requestLimit < 1) {
            $reasons[] = 'Batas request bulanan harus lebih besar dari nol.';
        }
        $maxPhotos = max(1, min(10, (int) Database::env('GOOGLE_PLACES_MAX_PHOTOS_PER_PLACE', '3')));
        return [
            'enabled' => $reasons === [],
            'reasons' => $reasons,
            'request_limit' => $requestLimit,
            'max_photos' => $maxPhotos,
        ];
    }

    /**
     * Retrieves a small, fresh set of Places photos for immediate display only.
     * No reviews field is requested, and no photo bytes or resource names are stored.
     *
     * @return list<array{image_url:string,source_url:string,attributions:list<array{name:string,url:?string,avatar:?string}>,permission_status:string,storage_eligible:bool,download_eligible:bool}>
     */
    public function retrieve(string $placeId, ?int $requestedLimit = null): array
    {
        $ready = self::readiness();
        if (!$ready['enabled']) {
            throw new GooglePlacesPhotoException('Penyedia foto Google nonaktif: ' . implode(' ', $ready['reasons']));
        }
        if (!preg_match('/^[A-Za-z0-9_-]{5,255}$/', $placeId)) {
            throw new GooglePlacesPhotoException('Place ID tidak tersedia atau formatnya tidak valid.');
        }
        $limit = max(1, min($ready['max_photos'], $requestedLimit ?? $ready['max_photos']));
        $apiKey = (string) Database::env('GOOGLE_PLACES_API_KEY', '');

        $this->reserveRequest($ready['request_limit']);
        $placeUrl = 'https://places.googleapis.com/v1/places/' . rawurlencode($placeId);
        $place = $this->getJson($placeUrl, [
            'X-Goog-Api-Key' => $apiKey,
            'X-Goog-FieldMask' => 'photos,googleMapsUri',
            'Accept' => 'application/json',
        ]);
        $mapsUri = $this->safeMapsUri($place['googleMapsUri'] ?? null);
        $photos = is_array($place['photos'] ?? null) ? array_slice($place['photos'], 0, $limit) : [];
        $results = [];

        foreach ($photos as $photo) {
            if (!is_array($photo) || !is_string($photo['name'] ?? null)
                || !preg_match('~^places/[A-Za-z0-9_-]{5,255}/photos/[A-Za-z0-9_-]{5,500}$~', $photo['name'])) {
                continue;
            }
            $this->reserveRequest($ready['request_limit']);
            $resourcePath = implode('/', array_map('rawurlencode', explode('/', $photo['name'])));
            $mediaUrl = 'https://places.googleapis.com/v1/' . $resourcePath
                . '/media?maxWidthPx=900&skipHttpRedirect=true';
            $media = $this->getJson($mediaUrl, [
                'X-Goog-Api-Key' => $apiKey,
                'Accept' => 'application/json',
            ]);
            $imageUrl = $this->safePhotoUri($media['photoUri'] ?? null);
            if ($imageUrl === null) continue;

            $results[] = [
                'image_url' => $imageUrl,
                'source_url' => $mapsUri ?? 'https://www.google.com/maps/search/?api=1&query_place_id=' . rawurlencode($placeId),
                'attributions' => $this->cleanAttributions($photo['authorAttributions'] ?? []),
                'permission_status' => 'display-only',
                'storage_eligible' => false,
                'download_eligible' => false,
            ];
        }
        return $results;
    }

    private function reserveRequest(int $limit): void
    {
        $month = (new \DateTimeImmutable('now'))->format('Y-m-01');
        $this->db->beginTransaction();
        try {
            $insert = $this->db->prepare(
                'INSERT IGNORE INTO provider_monthly_usage (provider_code, month_start, requests_reserved) VALUES (:provider, :month, 0)'
            );
            $insert->execute(['provider' => self::PROVIDER_CODE, 'month' => $month]);
            $read = $this->db->prepare(
                'SELECT requests_reserved FROM provider_monthly_usage WHERE provider_code = :provider AND month_start = :month FOR UPDATE'
            );
            $read->execute(['provider' => self::PROVIDER_CODE, 'month' => $month]);
            $used = (int) $read->fetchColumn();
            if ($used >= $limit) {
                $this->db->rollBack();
                throw new GooglePlacesPhotoException('Plafon request Places API bulan ini sudah tercapai.', 429);
            }
            $update = $this->db->prepare(
                'UPDATE provider_monthly_usage SET requests_reserved = requests_reserved + 1 WHERE provider_code = :provider AND month_start = :month'
            );
            $update->execute(['provider' => self::PROVIDER_CODE, 'month' => $month]);
            $this->db->commit();
        } catch (GooglePlacesPhotoException $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw new GooglePlacesPhotoException('Plafon Places API tidak dapat diperiksa; permintaan dihentikan.', 0, $error);
        }
    }

    /** @param array<string,string> $headers @return array<string,mixed> */
    private function getJson(string $url, array $headers): array
    {
        $response = $this->transport !== null
            ? ($this->transport)($url, $headers)
            : $this->nativeGet($url, $headers);
        if (!is_array($response) || !is_string($response['body'] ?? null)) {
            throw new GooglePlacesPhotoException('Google Places API tidak mengembalikan respons yang berhasil.');
        }
        $status = (int) ($response['status'] ?? 0);
        if ($status === 429) {
            throw new GooglePlacesPhotoException('Google Places API membatasi permintaan sementara.', 429);
        }
        if ($status < 200 || $status >= 300) {
            throw new GooglePlacesPhotoException('Google Places API tidak mengembalikan respons yang berhasil.');
        }
        if (strlen($response['body']) > self::MAX_RESPONSE_BYTES) {
            throw new GooglePlacesPhotoException('Respons Places API melampaui batas ukuran aman.');
        }
        $data = json_decode($response['body'], true);
        if (!is_array($data)) {
            throw new GooglePlacesPhotoException('Respons Places API tidak berformat JSON yang valid.');
        }
        return $data;
    }

    /** @param array<string,string> $headers @return array{status:int,body:string} */
    private function nativeGet(string $url, array $headers): array
    {
        $parts = parse_url($url);
        if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || ($parts['host'] ?? '') !== 'places.googleapis.com') {
            throw new GooglePlacesPhotoException('Host API tidak diizinkan.');
        }
        $headerLines = [];
        foreach ($headers as $name => $value) {
            if (!preg_match('/^[A-Za-z0-9-]+$/', $name) || str_contains($value, "\r") || str_contains($value, "\n")) {
                throw new GooglePlacesPhotoException('Header API tidak valid.');
            }
            $headerLines[] = $name . ': ' . $value;
        }
        $context = stream_context_create([
            'http' => [
                'method' => 'GET', 'header' => implode("\r\n", $headerLines),
                'timeout' => 8, 'ignore_errors' => true, 'follow_location' => 0, 'max_redirects' => 0,
            ],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $stream = @fopen($url, 'rb', false, $context);
        if ($stream === false) throw new GooglePlacesPhotoException('Google Places API tidak dapat dijangkau.');
        try {
            $body = stream_get_contents($stream, self::MAX_RESPONSE_BYTES + 1);
            $metadata = stream_get_meta_data($stream);
        } finally {
            fclose($stream);
        }
        $status = 0;
        foreach (($metadata['wrapper_data'] ?? []) as $header) {
            if (preg_match('~^HTTP/\S+\s+(\d{3})~', (string) $header, $match)) {
                $status = (int) $match[1];
                break;
            }
        }
        return ['status' => $status, 'body' => is_string($body) ? $body : ''];
    }

    private function safeMapsUri(mixed $uri): ?string
    {
        if (!is_string($uri)) return null;
        $parts = parse_url($uri);
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass'])
            || !in_array($host, ['google.com', 'www.google.com', 'maps.google.com'], true)) return null;
        return $uri;
    }

    private function safePhotoUri(mixed $uri): ?string
    {
        if (!is_string($uri)) return null;
        $parts = parse_url($uri);
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass'])
            || !preg_match('/^(?:[a-z0-9-]+\.)*googleusercontent\.com$/', $host)) return null;
        return $uri;
    }

    /** @return list<array{name:string,url:?string,avatar:?string}> */
    private function cleanAttributions(mixed $items): array
    {
        if (!is_array($items)) return [];
        $clean = [];
        foreach (array_slice($items, 0, 5) as $item) {
            if (!is_array($item) || !is_string($item['displayName'] ?? null)) continue;
            $name = trim(strip_tags($item['displayName']));
            if ($name === '') continue;
            $clean[] = [
                'name' => mb_substr($name, 0, 120, 'UTF-8'),
                'url' => $this->safeAuthorUri($item['uri'] ?? null),
                'avatar' => $this->safePhotoUri($item['photoUri'] ?? null),
            ];
        }
        return $clean;
    }

    private function safeAuthorUri(mixed $uri): ?string
    {
        if (!is_string($uri)) return null;
        if (str_starts_with($uri, '//')) $uri = 'https:' . $uri;
        $parts = parse_url($uri);
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass'])
            || !in_array($host, ['google.com', 'www.google.com', 'maps.google.com'], true)) return null;
        return $uri;
    }
}
