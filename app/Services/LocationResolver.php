<?php
declare(strict_types=1);

namespace Placefolio\Services;

final class LocationResolver
{
    private const FULL_HOSTS = ['google.com', 'www.google.com', 'maps.google.com', 'maps.google.co.uk', 'www.google.co.uk'];
    private const SHORT_HOSTS = ['maps.app.goo.gl', 'goo.gl'];

    /** Parse URL components only. This class deliberately performs no HTTP/DNS requests. */
    public function resolve(string $input): array
    {
        $submitted = trim($input);
        if ($submitted === '' || strlen($submitted) > 2048 || preg_match('/[\x00-\x20\x7F]/', $submitted)) {
            return $this->invalid('Masukkan tautan Google Maps yang valid.');
        }
        if (!filter_var($submitted, FILTER_VALIDATE_URL)) {
            return $this->invalid('Format URL tidak valid. Gunakan tautan HTTPS Google Maps.');
        }
        $parts = parse_url($submitted);
        if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https' || isset($parts['user']) || isset($parts['pass'])) {
            return $this->invalid('Hanya tautan HTTPS Google Maps yang diterima.');
        }
        if (isset($parts['port']) && $parts['port'] !== 443) {
            return $this->invalid('Tautan Google Maps harus menggunakan port HTTPS standar.');
        }
        $host = strtolower(rtrim((string) ($parts['host'] ?? ''), '.'));
        $path = (string) ($parts['path'] ?? '/');
        $isShort = in_array($host, self::SHORT_HOSTS, true)
            && ($host !== 'goo.gl' || str_starts_with($path, '/maps/'));
        if ($isShort) {
            return [
                'valid' => true, 'status' => 'short_link', 'submitted_url' => $submitted,
                'canonical_url' => null, 'display_name' => null, 'place_id' => null,
                'latitude' => null, 'longitude' => null,
                'message' => 'Tautan pendek dikenali, tetapi tidak dibuka atau diikuti otomatis. Tempel tautan Google Maps lengkap agar detail lokasi bisa dibaca.',
            ];
        }
        if (!in_array($host, self::FULL_HOSTS, true) || !preg_match('~^/maps(?:/|$)~i', $path)) {
            return $this->invalid('Domain atau jalur bukan tautan Google Maps yang didukung.');
        }

        $query = [];
        parse_str((string) ($parts['query'] ?? ''), $query);
        $label = null;
        if (preg_match('~^/maps/(?:place|search)/([^/]+)~i', $path, $match)) {
            $label = $this->cleanLabel(str_replace('+', ' ', rawurldecode($match[1])));
        }
        if ($label === null) {
            foreach (['q', 'query', 'destination'] as $key) {
                if (isset($query[$key]) && is_string($query[$key])) {
                    $label = $this->cleanLabel($query[$key]);
                    if ($label !== null) break;
                }
            }
        }
        $placeId = null;
        foreach (['query_place_id', 'place_id'] as $key) {
            if (isset($query[$key]) && is_string($query[$key]) && preg_match('/^[A-Za-z0-9_-]{5,255}$/', $query[$key])) {
                $placeId = $query[$key];
                break;
            }
        }
        if ($placeId === null && preg_match('/!1s([A-Za-z0-9_-]{5,255})/', (string) ($parts['fragment'] ?? ''), $m)) {
            $placeId = $m[1];
        }
        $lat = $lng = null;
        $coordinateText = $path . ' ' . (string) ($parts['fragment'] ?? '');
        $hasCoordinates = preg_match('~(?:^|/)@(-?\d{1,3}(?:\.\d+)?),(-?\d{1,3}(?:\.\d+)?)~', $path, $m) === 1
            || preg_match('/!3d(-?\d{1,3}(?:\.\d+)?)!4d(-?\d{1,3}(?:\.\d+)?)/', $coordinateText, $m) === 1;
        if (!$hasCoordinates) {
            foreach (['q', 'query', 'destination'] as $key) {
                $candidate = $query[$key] ?? null;
                if (is_string($candidate) && preg_match('/^\s*(-?\d{1,3}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)\s*$/', $candidate, $m)) {
                    $hasCoordinates = true;
                    break;
                }
            }
        }
        if ($hasCoordinates) {
            $candidateLat = (float) $m[1];
            $candidateLng = (float) $m[2];
            if ($candidateLat >= -90 && $candidateLat <= 90 && $candidateLng >= -180 && $candidateLng <= 180) {
                $lat = $candidateLat;
                $lng = $candidateLng;
            }
        }
        $status = ($placeId !== null || $lat !== null || $label !== null) ? 'resolved' : 'unresolved';
        $canonical = 'https://' . $host . $path;
        if (isset($parts['query']) && $parts['query'] !== '') {
            $canonical .= '?' . $parts['query'];
        }
        if (isset($parts['fragment']) && $parts['fragment'] !== '') {
            $canonical .= '#' . $parts['fragment'];
        }
        return [
            'valid' => true, 'status' => $status, 'submitted_url' => $submitted,
            'canonical_url' => $canonical, 'display_name' => $label, 'place_id' => $placeId,
            'latitude' => $lat, 'longitude' => $lng,
            'message' => $status === 'resolved'
                ? 'Informasi yang tertanam di tautan berhasil dibaca tanpa membuka listing. Placefolio belum terhubung ke sumber foto ulasan yang berizin.'
                : 'Tautan Maps dikenali, tetapi tidak memuat detail lokasi yang dapat dibaca dari URL.',
        ];
    }

    private function cleanLabel(string $value): ?string
    {
        $value = trim(preg_replace('/\s+/u', ' ', strip_tags($value)) ?? '');
        if ($value === '') return null;
        return mb_substr($value, 0, 255, 'UTF-8');
    }

    private function invalid(string $message): array
    {
        return [
            'valid' => false, 'status' => 'invalid', 'submitted_url' => null,
            'canonical_url' => null, 'display_name' => null, 'place_id' => null,
            'latitude' => null, 'longitude' => null, 'message' => $message,
        ];
    }
}
