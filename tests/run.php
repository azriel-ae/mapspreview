<?php
declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $prefix = 'Placefolio\\';
    if (!str_starts_with($class, $prefix)) return;
    $file = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) require $file;
});

use Placefolio\Services\LocationResolver;
use Placefolio\Services\GooglePlacesPhotoClient;
use Placefolio\Services\GooglePlacesPhotoProvider;
use Placefolio\Services\PhotoSourceProvider;
use Placefolio\Services\ProviderRegistry;

$tests = 0;
$failures = [];
$assert = static function (bool $condition, string $name) use (&$tests, &$failures): void {
    $tests++;
    if (!$condition) $failures[] = $name;
};
$resolver = new LocationResolver();

$r = $resolver->resolve('https://www.google.com/maps/place/Some+Cafe/@37.5665,126.9780,15z');
$assert($r['valid'] && $r['status'] === 'resolved', 'full place link accepted');
$assert($r['display_name'] === 'Some Cafe', 'place label extracted');
$assert($r['latitude'] === 37.5665 && $r['longitude'] === 126.978, 'coordinates extracted');

$r = $resolver->resolve('https://www.google.com/maps/search/?api=1&query=Central+Park&query_place_id=ChIJ12345');
$assert($r['valid'] && $r['display_name'] === 'Central Park', 'search query extracted');
$assert($r['place_id'] === 'ChIJ12345', 'place id extracted');

$r = $resolver->resolve('https://maps.app.goo.gl/abc123');
$assert($r['valid'] && $r['status'] === 'short_link' && $r['canonical_url'] === null, 'short link recognized without expansion');
$assert(!$resolver->resolve('http://www.google.com/maps/place/Test')['valid'], 'non-https URL rejected');
$assert(!$resolver->resolve('https://google.com.evil.test/maps/place/Test')['valid'], 'spoofed host rejected');
$assert(!$resolver->resolve('https://example.com/maps/place/Test')['valid'], 'non-Google host rejected');
$assert(!$resolver->resolve('https://user:pass@google.com/maps/place/Test')['valid'], 'userinfo URL rejected');
$assert(!$resolver->resolve('https://google.com/maps/place/Test' . str_repeat('a', 2050))['valid'], 'oversized URL rejected');
$r = $resolver->resolve('https://google.com/maps/@91,181,12z');
$assert($r['valid'] && $r['latitude'] === null && $r['longitude'] === null, 'out-of-range coordinates ignored');

$provider = new class implements PhotoSourceProvider {
    public function code(): string { return 'fixture'; }
    public function displayName(): string { return 'Fixture'; }
    public function search(array $location): array {
        return [
            ['preview_url'=>'https://example.test/photo/1','source'=>'fixture','source_reference'=>'https://example.test/photo/1','attribution'=>'Author','permission_status'=>'unknown','download_eligible'=>true],
            ['preview_url'=>'https://example.test/photo/2','source'=>'fixture','source_reference'=>'https://example.test/photo/2','attribution'=>'Author','permission_status'=>'licensed','download_eligible'=>true],
            ['preview_url'=>'https://example.test/photo/3','source'=>'fixture','source_reference'=>'https://example.test/photo/3','permission_status'=>'licensed','download_eligible'=>true],
            ['preview_url'=>'javascript:alert(1)','source'=>'fixture','source_reference'=>'https://example.test/photo/4','attribution'=>'Author','permission_status'=>'licensed','download_eligible'=>true],
        ];
    }
};
$assets = (new ProviderRegistry([$provider]))->search([]);
$assert(count($assets) === 2, 'assets without complete source metadata rejected');
$assert($assets[0]['download_eligible'] === false, 'unknown rights cannot enable download');
$assert($assets[1]['download_eligible'] === true, 'explicit license may enable individual download');

$requests = [];
$transport = static function (string $url, array $headers) use (&$requests): ?array {
    $requests[] = [$url, $headers];
    if (str_ends_with($url, '/v1/places/ChIJ12345')) {
        return ['photos' => [
            ['name'=>'places/ChIJ12345/photos/photo_1','authorAttributions'=>[['displayName'=>'Ari','uri'=>'//maps.google.com/maps/contrib/123','photoUri'=>'//lh3.googleusercontent.com/avatar']]],
            ['name'=>'places/ChIJ12345/photos/photo_2','authorAttributions'=>[]],
            ['name'=>'places/ChIJ12345/photos/photo_3','authorAttributions'=>[]],
        ]];
    }
    if (str_contains($url, '/media?')) return ['photoUri' => 'https://lh3.googleusercontent.com/photo-preview'];
    return null;
};
$apiClient = new GooglePlacesPhotoClient('test-key-that-is-never-sent-to-network', $transport);
$reserved = 0;
$provider = new GooglePlacesPhotoProvider($apiClient, static function () use (&$reserved): bool { return ++$reserved <= 3; }, 3, true);
$officialAssets = (new ProviderRegistry([$provider]))->search(['place_id'=>'ChIJ12345']);
$assert(count($officialAssets) === 2, 'official provider obeys photo count quota');
$assert($reserved === 4 && count($requests) === 3, 'monthly API quota reserves Details and media calls and blocks additional media request');
$assert($officialAssets[0]['permission_status'] === 'restricted' && !$officialAssets[0]['download_eligible'], 'Google photo preview is never enabled for download');
$assert($officialAssets[0]['author_attributions'][0]['display_name'] === 'Ari', 'photo author attribution is retained');
$assert($officialAssets[0]['author_attributions'][0]['uri'] === 'https://maps.google.com/maps/contrib/123', 'author profile URI is normalized and allowlisted');
$assert($officialAssets[0]['author_attributions'][0]['photo_uri'] === 'https://lh3.googleusercontent.com/avatar', 'author avatar URI is normalized and allowlisted');
$assert(str_starts_with($requests[0][0], 'https://places.googleapis.com/') && !str_contains($requests[0][0], 'test-key'), 'API key is sent only in request header, not query string');
$assert(($requests[0][1]['X-Goog-FieldMask'] ?? '') === 'id,photos', 'Place Details uses minimal field mask');

$callsBeforeNoPlaceId = count($requests);
$noIdProvider = new GooglePlacesPhotoProvider($apiClient, static fn (): bool => true, 3, true);
$assert($noIdProvider->search(['place_id'=>null]) === [] && count($requests) === $callsBeforeNoPlaceId, 'no Place ID causes no Google request');
$blockedProvider = new GooglePlacesPhotoProvider($apiClient, static fn (): bool => false, 3, true);
$assert($blockedProvider->search(['place_id'=>'ChIJ12345']) === [] && count($requests) === $callsBeforeNoPlaceId, 'exhausted monthly quota blocks even the Place Details request');

if ($failures !== []) {
    fwrite(STDERR, 'FAIL (' . count($failures) . '/' . $tests . '): ' . implode('; ', $failures) . PHP_EOL);
    exit(1);
}
echo "PASS: {$tests} assertions\n";
