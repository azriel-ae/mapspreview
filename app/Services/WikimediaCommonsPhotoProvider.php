<?php
declare(strict_types=1);

namespace Placefolio\Services;

final class WikimediaCommonsPhotoProvider implements PhotoSourceProvider
{
    private string $lastNotice = '';

    public function __construct(private readonly WikimediaCommonsClient $client) {}

    public function code(): string { return 'wikimedia_commons'; }
    public function displayName(): string { return 'Wikimedia Commons'; }
    public function notice(): string { return $this->lastNotice; }

    public function search(array $location): array
    {
        $this->lastNotice = '';
        $latitude = $location['latitude'] ?? null;
        $longitude = $location['longitude'] ?? null;
        if (!is_numeric($latitude) || !is_numeric($longitude)) {
            $this->lastNotice = 'Tautan ini tidak menyertakan koordinat. Commons hanya mencari berkas foto yang diberi geotag, jadi tautan lengkap dengan koordinat diperlukan.';
            return [];
        }
        $latitude = (float) $latitude;
        $longitude = (float) $longitude;
        if (!is_finite($latitude) || !is_finite($longitude) || $latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            $this->lastNotice = 'Koordinat lokasi tidak valid untuk pencarian foto Commons.';
            return [];
        }

        $radiusMeters = 1000;
        $pages = $this->client->nearbyFiles($latitude, $longitude, $radiusMeters, 12);
        if ($pages === []) {
            $errorCode = $this->client->lastErrorCode();
            $this->lastNotice = in_array($errorCode, ['ratelimited', 'maxlag', 'readonly'], true)
                ? 'Wikimedia Commons sedang membatasi permintaan. Tunggu sebentar sebelum mencoba lagi.'
                : ($this->client->lastRequestFailed()
                    ? 'Wikimedia Commons sedang tidak tersedia. Coba lagi nanti.'
                    : 'Commons belum menemukan foto berkas tergeotag dalam radius 1 km dari koordinat ini.');
            return [];
        }

        $assets = [];
        foreach ($pages as $page) {
            if (count($assets) >= 8) break;
            if (!is_array($page) || (int) ($page['ns'] ?? -1) !== 6 || !is_string($page['title'] ?? null)) continue;
            if (!str_starts_with($page['title'], 'File:')) continue;
            $coordinates = $page['coordinates'][0] ?? null;
            $image = $page['imageinfo'][0] ?? null;
            if (!is_array($coordinates) || !is_array($image)) continue;
            $photoLat = $coordinates['lat'] ?? null;
            $photoLon = $coordinates['lon'] ?? null;
            if (!is_numeric($photoLat) || !is_numeric($photoLon)) continue;
            $distance = $this->distanceMeters($latitude, $longitude, (float) $photoLat, (float) $photoLon);
            if (!is_finite($distance) || $distance > $radiusMeters) continue;

            $previewUrl = $this->safeHttpsUrl($image['thumburl'] ?? null, ['thumb.wikimedia.org', 'upload.wikimedia.org']);
            $originalUrl = $this->safeHttpsUrl($image['url'] ?? null, ['upload.wikimedia.org']);
            $sourceUrl = $this->safeHttpsUrl($image['descriptionurl'] ?? null, ['commons.wikimedia.org']);
            if ($previewUrl === null || $originalUrl === null || $sourceUrl === null) continue;

            $metadata = is_array($image['extmetadata'] ?? null) ? $image['extmetadata'] : [];
            $author = $this->metadataText($metadata, 'Artist', 300);
            $title = $this->metadataText($metadata, 'ImageDescription', 300);
            if ($title === '') $title = $this->metadataText($metadata, 'ObjectName', 300);
            if ($title === '') $title = $this->plainText(substr($page['title'], 5), 300);
            $rights = $this->rights($metadata);
            if ($author === '' || $title === '' || $rights === null) continue;

            $assets[] = [
                'source' => 'Wikimedia Commons',
                'source_reference' => $sourceUrl,
                'preview_url' => $previewUrl,
                'original_url' => $originalUrl,
                'attribution' => $author,
                'author_attributions' => [['display_name' => $author, 'uri' => null, 'photo_uri' => null]],
                'asset_title' => $title,
                'distance_m' => (int) round($distance),
                'license_name' => $rights['name'],
                'license_url' => $rights['url'],
                'permission_status' => $rights['status'],
                'download_eligible' => true,
                'retrieved_at' => gmdate('c'),
            ];
        }

        usort($assets, static fn (array $a, array $b): int => $a['distance_m'] <=> $b['distance_m']);
        if ($assets === []) {
            $this->lastNotice = 'Commons memiliki berkas tergeotag di sekitar titik ini, tetapi tidak ada yang lolos pemeriksaan URL, pembuat, dan lisensi yang didukung Placefolio.';
            return [];
        }
        $this->lastNotice = 'Foto diambil dari Wikimedia Commons, bukan dari foto ulasan Google Maps. Jarak menunjukkan kedekatan koordinat berkas dan lokasi; periksa halaman sumber untuk konteks dan ketentuan lisensi.';
        return $assets;
    }

    private function rights(array $metadata): ?array
    {
        $identifier = strtolower(trim($this->metadataText($metadata, 'License', 100)));
        $shortName = $this->metadataText($metadata, 'LicenseShortName', 120);
        $licenseUrlRaw = $this->metadataText($metadata, 'LicenseUrl', 1000);
        $licenseParts = $licenseUrlRaw !== '' ? parse_url($licenseUrlRaw) : false;
        $licenseHost = is_array($licenseParts) ? strtolower((string) ($licenseParts['host'] ?? '')) : '';
        $licensePath = is_array($licenseParts) ? (string) ($licenseParts['path'] ?? '') : '';
        $safeLicenseHost = in_array($licenseHost, ['creativecommons.org', 'www.creativecommons.org'], true)
            && (is_array($licenseParts) && ($licenseParts['scheme'] ?? '') === 'https' && !isset($licenseParts['user'], $licenseParts['pass'], $licenseParts['port']));

        if (preg_match('/^(?:pd(?:-|$)|public\s*domain)/i', $identifier) || preg_match('/^public\s*domain$/i', $shortName)) {
            return ['status' => 'public_domain', 'name' => $shortName !== '' ? $shortName : 'Public domain', 'url' => $safeLicenseHost ? $licenseUrlRaw : null];
        }
        if (in_array($identifier, ['cc0', 'cc-zero'], true)) {
            if (!$safeLicenseHost || !str_starts_with($licensePath, '/publicdomain/zero/')) return null;
            return ['status' => 'public_domain', 'name' => $shortName !== '' ? $shortName : 'CC0', 'url' => $licenseUrlRaw];
        }
        if (!preg_match('/^cc-by(?:-sa)?(?:-\d+(?:\.\d+)?)?$/', $identifier)) return null;
        if (!$safeLicenseHost || !preg_match('~^/licenses/by(?:-sa)?/\d+(?:\.\d+)?/?$~', $licensePath)) return null;
        $shareAlike = str_starts_with($identifier, 'cc-by-sa');
        if ($shareAlike !== str_contains($licensePath, '/by-sa/')) return null;
        if ($shortName === '') return null;
        return ['status' => 'licensed', 'name' => $shortName, 'url' => $licenseUrlRaw];
    }

    private function metadataText(array $metadata, string $key, int $maxLength): string
    {
        $value = $metadata[$key]['value'] ?? '';
        if (!is_string($value)) return '';
        return $this->plainText($value, $maxLength);
    }

    private function plainText(string $value, int $maxLength): string
    {
        $text = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text) ?? '';
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
        return function_exists('mb_substr') ? mb_substr($text, 0, $maxLength, 'UTF-8') : substr($text, 0, $maxLength);
    }

    private function safeHttpsUrl(mixed $url, array $allowedHosts): ?string
    {
        if (!is_string($url) || strlen($url) > 4096 || !filter_var($url, FILTER_VALIDATE_URL)) return null;
        $parts = parse_url($url);
        if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || isset($parts['user'], $parts['pass'], $parts['port'])) return null;
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (!in_array($host, $allowedHosts, true)) return null;
        return $url;
    }

    private function distanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        if (!is_finite($lat2) || !is_finite($lon2) || $lat2 < -90 || $lat2 > 90 || $lon2 < -180 || $lon2 > 180) return INF;
        $earthRadius = 6371008.8;
        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);
        $a = sin($latDelta / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lonDelta / 2) ** 2;
        return $earthRadius * 2 * atan2(sqrt($a), sqrt(max(0.0, 1 - $a)));
    }
}
