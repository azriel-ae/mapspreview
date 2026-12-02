<?php
declare(strict_types=1);

namespace Placefolio\Services;

final class GooglePlacesPhotoClient
{
    /** @param null|callable(string,array<string,string>):?array $transport Test seam; production uses the fixed Google endpoint. */
    public function __construct(private readonly string $apiKey, private $transport = null) {}

    public function fetchPhotos(string $placeId): ?array
    {
        if (!preg_match('/^[A-Za-z0-9_-]{5,255}$/', $placeId)) return null;
        $url = 'https://places.googleapis.com/v1/places/' . rawurlencode($placeId);
        $data = $this->get($url, ['X-Goog-FieldMask' => 'id,photos']);
        return is_array($data) && isset($data['photos']) && is_array($data['photos']) ? $data['photos'] : (is_array($data) ? [] : null);
    }

    public function fetchPhotoUri(string $resourceName): ?string
    {
        if (!preg_match('~^places/[A-Za-z0-9_-]{5,255}/photos/[A-Za-z0-9_-]{1,512}$~', $resourceName)) return null;
        $path = implode('/', array_map('rawurlencode', explode('/', $resourceName)));
        $data = $this->get('https://places.googleapis.com/v1/' . $path . '/media?maxWidthPx=960&skipHttpRedirect=true');
        $uri = $data['photoUri'] ?? null;
        if (!is_string($uri) || strlen($uri) > 4096) return null;
        $parts = parse_url($uri);
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (($parts['scheme'] ?? '') !== 'https' || !preg_match('/^[a-z0-9.-]+\.googleusercontent\.com$/', $host)) return null;
        return $uri;
    }

    private function get(string $url, array $extraHeaders = []): ?array
    {
        if (strlen($this->apiKey) < 20) return null;
        $headers = ['X-Goog-Api-Key' => $this->apiKey, 'Accept' => 'application/json'] + $extraHeaders;
        if (is_callable($this->transport)) {
            return ($this->transport)($url, $headers);
        }
        $headerLines = [];
        foreach ($headers as $name => $value) $headerLines[] = $name . ': ' . $value;
        $context = stream_context_create([
            'http' => [
                'method' => 'GET', 'header' => implode("\r\n", $headerLines),
                'timeout' => 6, 'ignore_errors' => true, 'follow_location' => 0, 'max_redirects' => 0,
            ],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $body = @file_get_contents($url, false, $context);
        $status = 0;
        foreach ($http_response_header ?? [] as $line) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $line, $match)) $status = (int) $match[1];
        }
        if (!is_string($body) || $status < 200 || $status >= 300) {
            error_log('Placefolio Places API request failed with HTTP ' . $status);
            return null;
        }
        $decoded = json_decode($body, true);
        return is_array($decoded) ? $decoded : null;
    }
}
