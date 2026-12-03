<?php
declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $prefix = 'Placefolio\\';
    if (!str_starts_with($class, $prefix)) return;
    $file = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) require $file;
});

use Placefolio\Controllers\LocationController;
use Placefolio\Core\Database;
use Placefolio\Services\LocationResolver;
use Placefolio\Services\GooglePlacesPhotoClient;
use Placefolio\Services\GooglePlacesPhotoProvider;
use Placefolio\Services\PhotoSourceProvider;
use Placefolio\Services\ProviderRegistry;
use Placefolio\Services\WikimediaCommonsClient;
use Placefolio\Services\WikimediaCommonsPhotoProvider;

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

$commonsFixture = [
    'ns' => 6,
    'title' => 'File:Fixture place.jpg',
    'coordinates' => [['lat' => 37.78918, 'lon' => -122.40335]],
    'imageinfo' => [[
        'thumburl' => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/a/ab/Fixture.jpg/960px-Fixture.jpg',
        'url' => 'https://upload.wikimedia.org/wikipedia/commons/a/ab/Fixture.jpg',
        'descriptionurl' => 'https://commons.wikimedia.org/wiki/File:Fixture_place.jpg',
        'extmetadata' => [
            'Artist' => ['value' => '<a href="//commons.wikimedia.org/wiki/User:Alice">Alice &amp; Co</a>'],
            'ImageDescription' => ['value' => '<p>Sample &amp; Test</p>'],
            'License' => ['value' => 'cc-by-sa-4.0'],
            'LicenseShortName' => ['value' => 'CC BY-SA 4.0'],
            'LicenseUrl' => ['value' => 'https://creativecommons.org/licenses/by-sa/4.0'],
        ],
    ]],
];
$commonsBadLicense = $commonsFixture;
$commonsBadLicense['title'] = 'File:Unknown rights.jpg';
$commonsBadLicense['imageinfo'][0]['extmetadata']['License']['value'] = 'all-rights-reserved';
$commonsBadLicense['imageinfo'][0]['extmetadata']['LicenseShortName']['value'] = 'All rights reserved';
$commonsBadHost = $commonsFixture;
$commonsBadHost['title'] = 'File:Unsafe host.jpg';
$commonsBadHost['imageinfo'][0]['thumburl'] = 'https://evil.example/track.jpg';
$commonsNoArtist = $commonsFixture;
$commonsNoArtist['title'] = 'File:No creator.jpg';
unset($commonsNoArtist['imageinfo'][0]['extmetadata']['Artist']);
$commonsNoArtist['imageinfo'][0]['extmetadata']['Credit'] = ['value' => 'Own work'];
$commonsRequests = [];
$commonsTransport = static function (string $url, array $headers) use (&$commonsRequests, $commonsFixture, $commonsBadLicense, $commonsBadHost, $commonsNoArtist): ?array {
    $commonsRequests[] = [$url, $headers];
    return ['query' => ['pages' => [
        '501' => $commonsFixture,
        '502' => $commonsBadLicense,
        '503' => $commonsBadHost,
        '504' => $commonsNoArtist,
    ]]];
};
$commonsClient = new WikimediaCommonsClient($commonsTransport);
$commonsProvider = new WikimediaCommonsPhotoProvider($commonsClient);
$commonsAssets = (new ProviderRegistry([$commonsProvider]))->search(['latitude' => 37.78918, 'longitude' => -122.40335]);
$assert(count($commonsRequests) === 1 && count($commonsAssets) === 1, 'Commons geosearch uses one request and filters unsafe or unlicensed records');
$assert($commonsAssets[0]['source'] === 'Wikimedia Commons' && $commonsAssets[0]['download_eligible'] === true, 'Commons asset keeps its own source and recognized reuse state');
$assert($commonsAssets[0]['author_attributions'][0]['display_name'] === 'Alice & Co', 'Commons author metadata is converted to safe plain text');
$assert($commonsAssets[0]['asset_title'] === 'Sample & Test' && $commonsAssets[0]['license_name'] === 'CC BY-SA 4.0', 'Commons title and license metadata are retained');
$assert($commonsAssets[0]['distance_m'] === 0 && $commonsAssets[0]['source_reference'] === 'https://commons.wikimedia.org/wiki/File:Fixture_place.jpg', 'Commons result includes geotag distance and the canonical file page');
parse_str((string) parse_url($commonsRequests[0][0], PHP_URL_QUERY), $commonsQuery);
$assert(($commonsQuery['generator'] ?? '') === 'geosearch' && ($commonsQuery['ggsnamespace'] ?? '') === '6' && ($commonsQuery['ggsradius'] ?? '') === '1000' && ($commonsQuery['ggslimit'] ?? '') === '12', 'Commons query is fixed to geotagged files, a 1 km radius, and bounded results');
$assert(str_contains($commonsRequests[0][0], 'prop=coordinates%7Cimageinfo') && str_contains((string) ($commonsRequests[0][1]['User-Agent'] ?? ''), 'Placefolio/1.0'), 'Commons query requests coordinates and image metadata with an identifying User-Agent');
$callsBeforeNoCoordinates = count($commonsRequests);
$noCoordinateCommons = new WikimediaCommonsPhotoProvider(new WikimediaCommonsClient($commonsTransport));
$assert($noCoordinateCommons->search(['place_id' => 'ChIJ12345']) === [] && count($commonsRequests) === $callsBeforeNoCoordinates, 'Commons sends no request when the Maps link has no coordinates');
$assert(str_contains($noCoordinateCommons->notice(), 'tidak menyertakan koordinat'), 'no-coordinate empty state explains the limitation');
$throttledCommons = new WikimediaCommonsPhotoProvider(new WikimediaCommonsClient(static fn (string $url, array $headers): array => ['error' => ['code' => 'ratelimited']]));
$assert($throttledCommons->search(['latitude' => 37.78918, 'longitude' => -122.40335]) === [], 'Commons API errors fail closed without assets');
$assert(str_contains($throttledCommons->notice(), 'sedang membatasi'), 'Commons rate-limit response explains the retry condition');

$_ENV['GOOGLE_PLACES_ENABLED'] = 'true';
$_ENV['GOOGLE_PLACES_API_KEY'] = '';
$_ENV['GOOGLE_PLACES_MONTHLY_API_REQUEST_LIMIT'] = '0';
$googleOnlyController = new LocationController();
$loadPhotoAssets = new ReflectionMethod(LocationController::class, 'loadPhotoAssets');
$googleOnlyAssets = $loadPhotoAssets->invoke($googleOnlyController, ['latitude' => 37.5665, 'longitude' => 126.978]);
$noticeProperty = new ReflectionProperty(LocationController::class, 'providerNotice');
$googleOnlyNotice = $noticeProperty->getValue($googleOnlyController);
$assert($googleOnlyAssets === [] && str_contains($googleOnlyNotice, 'API key'), 'Google-only mode without an API key returns an explanatory empty state');
$assert(!isset($_SESSION['commons_search_times']), 'Google-only mode never starts or reserves a Commons search');

$_ENV['DATABASE_URL'] = 'mysql://placefolio:p%40ss%2Fword@db.example:3307/placefolio_test?charset=utf8mb4';
$assert(Database::configured(), 'DATABASE_URL counts as configured persistence');
$settingsMethod = new ReflectionMethod(Database::class, 'connectionSettings');
$dbSettings = $settingsMethod->invoke(null);
$assert($dbSettings[0] === 'mysql:host=db.example;port=3307;dbname=placefolio_test;charset=utf8mb4', 'DATABASE_URL builds a validated MySQL DSN');
$assert($dbSettings[1] === 'placefolio' && $dbSettings[2] === 'p@ss/word', 'DATABASE_URL decodes username and password safely');
$_ENV['TEST_CONFIG_ZERO'] = '0';
$assert(Database::env('TEST_CONFIG_ZERO') === '0', 'environment values equal to zero are preserved');
$_ENV['DATABASE_URL'] = 'postgres://user:secret@db.example/placefolio';
$invalidUrlIsSafe = false;
try {
    $settingsMethod->invoke(null);
} catch (\RuntimeException $error) {
    $invalidUrlIsSafe = !str_contains($error->getMessage(), 'secret');
}
$assert($invalidUrlIsSafe, 'unsupported database URL is rejected without exposing credentials');
$schema = file_get_contents(dirname(__DIR__) . '/database/schema.sql');
$assert(is_string($schema) && str_contains($schema, 'CREATE TABLE IF NOT EXISTS') && preg_match('/^CREATE TABLE (?!IF NOT EXISTS)/m', $schema) === 0, 'schema bootstrap only creates missing tables');

if ($failures !== []) {
    fwrite(STDERR, 'FAIL (' . count($failures) . '/' . $tests . '): ' . implode('; ', $failures) . PHP_EOL);
    exit(1);
}
echo "PASS: {$tests} assertions\n";
