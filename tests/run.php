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
use Placefolio\Services\GooglePlacesPhotoProvider;
use Placefolio\Services\LocationResolver;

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
$result = $resolver->resolve('https://www.google.com/maps/search/?api=1&query=Central+Park&query_place_id=ChIJ12345');
$assert($result['valid'] && $result['display_name'] === 'Central Park', 'search query extracted');
$assert($result['place_id'] === 'ChIJ12345', 'Place ID parsed from URL text');
$result = $resolver->resolve('https://maps.app.goo.gl/abc123');
$assert($result['valid'] && $result['status'] === 'short_link' && $result['canonical_url'] === null, 'short link recognized without expansion');
$assert(!$resolver->resolve('http://www.google.com/maps/place/Test')['valid'], 'non-HTTPS URL rejected');
$assert(!$resolver->resolve('https://google.com.evil.test/maps/place/Test')['valid'], 'spoofed host rejected');
$assert(!$resolver->resolve('https://example.com/maps/place/Test')['valid'], 'non-Google host rejected');
$assert(!$resolver->resolve('https://user:pass@google.com/maps/place/Test')['valid'], 'userinfo URL rejected');
$assert(!$resolver->resolve('https://google.com/maps/place/Test' . str_repeat('a', 2050))['valid'], 'oversized URL rejected');
$result = $resolver->resolve('https://google.com/maps/@91,181,12z');
$assert($result['valid'] && $result['latitude'] === null && $result['longitude'] === null, 'out-of-range coordinates ignored');
$result = $resolver->resolve('https://www.google.com/maps/place/Without+ID');
$assert($result['valid'] && $result['place_id'] === null, 'a valid place URL may not contain a Place ID');
$assert(!$resolver->resolve('javascript://google.com/maps/place/Test')['valid'], 'active/non-HTTPS schemes rejected');

$_ENV['GOOGLE_PLACES_ENABLED'] = 'false';
$_ENV['GOOGLE_PLACES_OWNER_APPROVED'] = 'false';
$_ENV['GOOGLE_PLACES_API_KEY'] = '';
$_ENV['GOOGLE_PLACES_MONTHLY_REQUEST_LIMIT'] = '0';
$providerReadiness = GooglePlacesPhotoProvider::readiness();
$assert($providerReadiness['enabled'] === false && count($providerReadiness['reasons']) >= 4, 'Google photo provider requires enablement, owner approval, API key, and request cap');
unset($_ENV['GOOGLE_PLACES_ENABLED'], $_ENV['GOOGLE_PLACES_OWNER_APPROVED'], $_ENV['GOOGLE_PLACES_API_KEY'], $_ENV['GOOGLE_PLACES_MONTHLY_REQUEST_LIMIT']);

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
$databaseClass = file_get_contents($root . '/app/Core/Database.php');
$controller = file_get_contents($root . '/app/Controllers/LocationController.php');
$routes = file_get_contents($root . '/public/index.php');
$script = file_get_contents($root . '/public/assets/app.js');
$schema = file_get_contents($root . '/database/schema.sql');
$migration = file_get_contents($root . '/bin/migrate.php');
$view = file_get_contents($root . '/app/Views/gallery.php');
$assert(is_string($controller) && str_contains($controller, 'GooglePlacesPhotoProvider::readiness()') && str_contains($controller, 'verifyCsrf'), 'provider endpoint is gated and CSRF-checked');
$assert(is_string($routes) && str_contains($routes, "'/maps-photos'") && !str_contains($routes, '/photos/' . 'upload'), 'photo provider route remains and legacy upload route is absent');
$assert(is_string($routes) && !str_contains($routes, '/photos/' . 'view') && !str_contains($routes, '/photos/' . 'delete'), 'legacy photo view and delete routes are absent');
$assert(is_string($schema) && preg_match('/^CREATE TABLE (?!IF NOT EXISTS)/m', $schema) === 0, 'all new schema table definitions are idempotent');
$assert(is_string($schema) && !str_contains($schema, 'manual_photos') && !str_contains($schema, 'blob_data'), 'new schema has no upload-specific tables or BLOBs');
$assert(is_string($migration) && !preg_match('/\b(?:ALTER|DROP)\s+TABLE\b/i', $migration), 'migration never changes or drops existing tables');
$assert(is_string($databaseClass) && str_contains($databaseClass, 'assertTestDatabaseTarget') && str_contains($databaseClass, 'SELECT DATABASE()') && str_contains($databaseClass, 'placefolio_test'), 'APP_ENV=test connection is restricted to the verified disposable database');
$assert(is_string($script) && str_contains($script, 'select-all-photos') && str_contains($script, 'photo-select') && !str_contains($script, '/photos/' . 'view'), 'transient photo selection exists without local photo serving');
$assert(is_string($script) && str_contains($script, 'card.dataset.photoCard ='), 'rendered photo cards are included in filter and selection queries');
$assert(is_string($view) && str_contains($view, 'download_eligible') === false && str_contains($view, 'Muat foto Places'), 'gallery exposes only the transient provider action and no download control');
$assert(is_string($view) && str_contains($view, 'Tidak ada permintaan foto yang dikirim') && str_contains($view, 'Placefolio tidak menampilkan gambar contoh'), 'gallery explains disabled provider and uses an explicit no-placeholder empty state');

if ($failures !== []) {
    fwrite(STDERR, 'FAIL (' . count($failures) . '/' . $tests . '): ' . implode('; ', $failures) . PHP_EOL);
    exit(1);
}
echo "PASS: {$tests} assertions\n";
