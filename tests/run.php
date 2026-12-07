<?php
declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $prefix = 'Placefolio\\';
    if (!str_starts_with($class, $prefix)) return;
    $file = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) require $file;
});

use Placefolio\Core\Database;
use Placefolio\Core\SessionManager;
use Placefolio\Services\LocationResolver;
use Placefolio\Services\PhotoCollectionProviderInterface;
use Placefolio\Services\PhotoProviderRegistry;

$tests = 0;
$failures = [];
$assert = static function (bool $condition, string $name) use (&$tests, &$failures): void {
    $tests++;
    if (!$condition) $failures[] = $name;
};
$resolver = new LocationResolver();

$result = $resolver->resolve('https://www.google.com/maps/place/Some+Cafe/@37.5665,126.9780,15z');
$assert($result['valid'] && $result['status'] === 'resolved', 'full Maps link accepted');
$assert($result['display_name'] === 'Some Cafe', 'place label extracted from URL');
$assert($result['latitude'] === 37.5665 && $result['longitude'] === 126.978, 'coordinates parsed locally');
$assert(!str_contains($result['message'], 'Places') && str_contains($result['message'], 'belum terhubung'), 'resolver does not imply the removed Places integration can be enabled');
$result = $resolver->resolve('https://www.google.com/maps/search/?api=1&query=Central+Park&query_place_id=ChIJ12345');
$assert($result['valid'] && $result['display_name'] === 'Central Park', 'search query extracted');
$assert($result['place_id'] === 'ChIJ12345', 'Place ID parsed from URL text');
$result = $resolver->resolve('https://maps.app.goo.gl/abc123');
$assert($result['valid'] && $result['status'] === 'short_link' && $result['canonical_url'] === null, 'short link recognized without expansion');
$assert(!$resolver->resolve('http://www.google.com/maps/place/Test')['valid'], 'non-HTTPS URL rejected');
$assert($resolver->resolve('https://www.google.com:443/maps/place/Test')['valid'], 'standard HTTPS port accepted');
$assert(!$resolver->resolve('https://www.google.com:8443/maps/place/Test')['valid'], 'nonstandard HTTPS port rejected');
$assert(!$resolver->resolve('https://google.com.evil.test/maps/place/Test')['valid'], 'spoofed host rejected');
$assert(!$resolver->resolve('https://example.com/maps/place/Test')['valid'], 'non-Google host rejected');
$assert(!$resolver->resolve('https://user:pass@google.com/maps/place/Test')['valid'], 'userinfo URL rejected');
$assert(!$resolver->resolve('https://google.com/maps/place/Test' . str_repeat('a', 2050))['valid'], 'oversized URL rejected');
$result = $resolver->resolve('https://google.com/maps/@91,181,12z');
$assert($result['valid'] && $result['latitude'] === null && $result['longitude'] === null, 'out-of-range coordinates ignored');
$result = $resolver->resolve('https://www.google.com/maps/place/Test?tracking=look%4012%2C34#note@56,78');
$assert($result['valid'] && $result['latitude'] === null && $result['longitude'] === null, 'arbitrary query and fragment text cannot supply coordinates');
$result = $resolver->resolve('https://www.google.com/maps/search/?api=1&query=12.5%2C-45.6');
$assert($result['latitude'] === 12.5 && $result['longitude'] === -45.6, 'explicit coordinate query pair is parsed');
$result = $resolver->resolve('https://www.google.com/maps/place/Test/data=!3d12.5!4d-45.6');
$assert($result['latitude'] === 12.5 && $result['longitude'] === -45.6, 'structured Maps data coordinates are parsed');
$result = $resolver->resolve('https://www.google.com/maps/place/Without+ID');
$assert($result['valid'] && $result['place_id'] === null, 'a valid place URL may not contain a Place ID');
$assert(!$resolver->resolve('javascript://google.com/maps/place/Test')['valid'], 'active/non-HTTPS schemes rejected');

$emptyRegistry = new PhotoProviderRegistry();
$providerStatus = $emptyRegistry->availabilityFor(['place_id' => 'ChIJ12345']);
$assert($providerStatus['available'] === false && $providerStatus['provider'] === null, 'no source is registered for arbitrary Maps URLs');
$assert(str_contains($providerStatus['message'], 'tidak mengirim permintaan foto'), 'empty registry explains no photo request is made');
$stubProvider = new class implements PhotoCollectionProviderInterface {
    public function code(): string { return 'licensed-test-provider'; }
    public function supports(array $location): bool { return ($location['place_id'] ?? null) === 'ChIJ12345'; }
    public function collect(array $location): array { return []; }
};
$registered = new PhotoProviderRegistry([$stubProvider]);
$assert($registered->providerFor(['place_id' => 'ChIJ12345']) === $stubProvider, 'registry selects an explicitly registered provider by location');
$assert($registered->providerFor(['place_id' => 'OTHER']) === null, 'registry does not use a provider outside its declared location scope');

$_ENV['SESSION_TTL_DAYS'] = '30';
$assert(SessionManager::lifetimeDays() === 7, 'temporary project retention cannot exceed seven days');
unset($_ENV['SESSION_TTL_DAYS']);
$_ENV['SESSION_TTL_DAYS'] = '0';
$assert(SessionManager::lifetimeDays() === 1, 'temporary project retention has a one-day lower bound');
unset($_ENV['SESSION_TTL_DAYS']);

$_ENV['DATABASE_URL'] = 'mysql://placefolio:p%40ss%2Fword@db.example:3307/placefolio_test?charset=utf8mb4';
$assert(Database::configured(), 'DATABASE_URL counts as configured persistence');
$settingsMethod = new ReflectionMethod(Database::class, 'connectionSettings');
$dbSettings = $settingsMethod->invoke(null);
$assert($dbSettings[0] === 'mysql:host=db.example;port=3307;dbname=placefolio_test;charset=utf8mb4', 'DATABASE_URL builds a validated MySQL DSN');
$assert($dbSettings[1] === 'placefolio' && $dbSettings[2] === 'p@ss/word', 'DATABASE_URL decodes credentials safely');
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
unset($_ENV['DATABASE_URL'], $_ENV['TEST_CONFIG_ZERO']);

$root = dirname(__DIR__);
$controller = file_get_contents($root . '/app/Controllers/LocationController.php');
$routes = file_get_contents($root . '/public/index.php');
$security = file_get_contents($root . '/app/Core/Security.php');
$script = file_get_contents($root . '/public/assets/app.js');
$schema = file_get_contents($root . '/database/schema.sql');
$migration = file_get_contents($root . '/bin/migrate.php');
$view = file_get_contents($root . '/app/Views/gallery.php');
$envExample = file_get_contents($root . '/.env.example');
$assert(is_string($controller) && str_contains($controller, 'LocationResolver') && !str_contains($controller, 'GooglePlaces'), 'controller keeps local resolution and has no active Places provider');
$assert(is_string($routes) && !str_contains($routes, '/maps-photos') && !str_contains($routes, '/photos/' . 'upload'), 'photo API and legacy upload routes are absent');
$assert(is_string($security) && !str_contains($security, 'googleusercontent.com'), 'CSP does not allow an unused external Google photo host');
$assert(is_string($routes) && !str_contains($routes, '/photos/' . 'view') && !str_contains($routes, '/photos/' . 'delete'), 'legacy photo view and delete routes are absent');
$assert(is_string($schema) && preg_match('/^CREATE TABLE (?!IF NOT EXISTS)/m', $schema) === 0, 'all new schema table definitions are idempotent');
$assert(is_string($schema) && !str_contains($schema, 'manual_photos') && !str_contains($schema, 'blob_data'), 'new schema has no upload-specific tables or BLOBs');
$assert(is_string($migration) && !preg_match('/\b(?:ALTER|DROP)\s+TABLE\b/i', $migration), 'migration never changes or drops existing tables');
$assert(is_string($script) && !str_contains($script, 'fetch(') && !str_contains($script, 'maps-photos'), 'browser script sends no photo-provider requests');
$assert(is_string($view) && !str_contains($view, 'download_eligible') && !str_contains($view, 'type="file"') && !str_contains($view, 'Muat foto Places'), 'gallery has no upload or download affordance');
$assert(is_string($view) && str_contains($view, 'Belum ada foto untuk ditampilkan') && str_contains($view, 'tidak membuat foto contoh'), 'gallery has an honest empty state without dummy photos');
$assert(is_string($envExample) && !str_contains($envExample, 'GOOGLE_PLACES_'), 'example environment contains no Google Places API configuration');

if ($failures !== []) {
    fwrite(STDERR, 'FAIL (' . count($failures) . '/' . $tests . '): ' . implode('; ', $failures) . PHP_EOL);
    exit(1);
}
echo "PASS: {$tests} assertions\n";
