<?php
declare(strict_types=1);

namespace Placefolio\Services;

final class WikimediaCommonsClient
{
    private const ENDPOINT = 'https://commons.wikimedia.org/w/api.php';
    private bool $lastRequestFailed = false;
    private string $lastErrorCode = '';

    /** @param null|callable(string,array<string,string>):?array $transport Test seam; production uses the fixed Commons API endpoint. */
    public function __construct(private $transport = null) {}

    /** @return list<array<string,mixed>> Geotagged File namespace pages with coordinates and imageinfo. */
    public function nearbyFiles(float $latitude, float $longitude, int $radiusMeters = 1000, int $limit = 8): array
    {
        $this->lastRequestFailed = false;
        $this->lastErrorCode = '';
        if (!is_finite($latitude) || !is_finite($longitude) || $latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            return [];
        }

        $radiusMeters = max(50, min(2000, $radiusMeters));
        $limit = max(1, min(12, $limit));
        $query = [
            'action' => 'query',
            'generator' => 'geosearch',
            'ggscoord' => sprintf('%.7F|%.7F', $latitude, $longitude),
            'ggsradius' => (string) $radiusMeters,
            'ggslimit' => (string) $limit,
            'ggsnamespace' => '6',
            'prop' => 'coordinates|imageinfo',
            'coprop' => 'type',
            'iiprop' => 'url|extmetadata',
            'iiurlwidth' => '960',
            'format' => 'json',
            'formatversion' => '1',
        ];
        $data = $this->get($query);
        $pages = $data['query']['pages'] ?? null;
        if (!is_array($pages)) return [];

        $results = [];
        foreach ($pages as $page) {
            if (is_array($page)) $results[] = $page;
        }
        return $results;
    }

    public function lastRequestFailed(): bool
    {
        return $this->lastRequestFailed;
    }

    public function lastErrorCode(): string
    {
        return $this->lastErrorCode;
    }

    private function get(array $query): ?array
    {
        $url = self::ENDPOINT . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        $headers = [
            'Accept' => 'application/json',
            'User-Agent' => 'Placefolio/1.0 (https://github.com/azriel-ae/mapspreview)',
        ];
        if (is_callable($this->transport)) {
            try {
                $result = ($this->transport)($url, $headers);
                if (!is_array($result)) {
                    $this->lastRequestFailed = true;
                    $this->lastErrorCode = 'transport_error';
                    return null;
                }
                if (isset($result['error'])) {
                    $this->lastRequestFailed = true;
                    $code = $result['error']['code'] ?? '';
                    $this->lastErrorCode = is_string($code) && preg_match('/^[a-z0-9_-]{1,80}$/i', $code) ? strtolower($code) : 'api_error';
                    return null;
                }
                return is_array($result) ? $result : null;
            } catch (\Throwable $error) {
                $this->lastRequestFailed = true;
                error_log('Placefolio Wikimedia Commons test transport failed: ' . $error->getMessage());
                return null;
            }
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => "Accept: application/json\r\nUser-Agent: " . $headers['User-Agent'],
                'timeout' => 6,
                'ignore_errors' => true,
                'follow_location' => 0,
                'max_redirects' => 0,
            ],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $body = @file_get_contents($url, false, $context);
        $status = 0;
        foreach ($http_response_header ?? [] as $line) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $line, $match)) $status = (int) $match[1];
        }
        if (!is_string($body) || $status < 200 || $status >= 300) {
            $this->lastRequestFailed = true;
            error_log('Placefolio Wikimedia Commons API request failed with HTTP ' . $status);
            return null;
        }
        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            $this->lastRequestFailed = true;
            $this->lastErrorCode = 'invalid_json';
            error_log('Placefolio Wikimedia Commons API returned invalid JSON.');
            return null;
        }
        if (isset($decoded['error'])) {
            $this->lastRequestFailed = true;
            $code = $decoded['error']['code'] ?? '';
            $this->lastErrorCode = is_string($code) && preg_match('/^[a-z0-9_-]{1,80}$/i', $code) ? strtolower($code) : 'api_error';
            error_log('Placefolio Wikimedia Commons API returned error code ' . $this->lastErrorCode . '.');
            return null;
        }
        return $decoded;
    }
}
