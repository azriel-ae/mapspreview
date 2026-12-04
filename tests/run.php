<?php
declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $prefix = 'Placefolio\\';
    if (!str_starts_with($class, $prefix)) return;
    $file = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) require $file;
});

use Placefolio\Core\Database;
use Placefolio\Repositories\ManualPhotoRepository;
use Placefolio\Services\LocationResolver;
use Placefolio\Services\ManualPhotoException;
use Placefolio\Services\ManualPhotoStorage;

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

$validImagePath = tempnam(sys_get_temp_dir(), 'placefolio-image-');
$invalidImagePath = tempnam(sys_get_temp_dir(), 'placefolio-not-image-');
$pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/b6cAAAAASUVORK5CYII=', true);
$assert(is_string($pngBytes) && file_put_contents($validImagePath, $pngBytes) !== false, 'valid PNG fixture is written');
file_put_contents($invalidImagePath, 'not an image');
$imageMetadata = ManualPhotoStorage::inspect($validImagePath);
$assert($imageMetadata['mime_type'] === 'image/png' && $imageMetadata['width'] === 1 && $imageMetadata['height'] === 1, 'manual photo is validated from actual image bytes');
$invalidImageRejected = false;
try {
    ManualPhotoStorage::inspect($invalidImagePath);
} catch (ManualPhotoException) {
    $invalidImageRejected = true;
}
$assert($invalidImageRejected, 'non-image upload bytes are rejected');
$assert(ManualPhotoStorage::safeOriginalName('../../foto.jpg') === 'foto.jpg', 'original filename paths are reduced to a safe basename');
$invalidKeyRejected = false;
try {
    (new ManualPhotoStorage(sys_get_temp_dir()))->pathFor('../outside.jpg');
} catch (ManualPhotoException) {
    $invalidKeyRejected = true;
}
$assert($invalidKeyRejected, 'manual photo storage keys reject path traversal');
$assert(ManualPhotoRepository::MAX_PHOTOS_PER_PROJECT === 30 && ManualPhotoRepository::MAX_BYTES_PER_PROJECT === 104_857_600, 'manual gallery count and storage quotas are bounded');
unlink($validImagePath);
unlink($invalidImagePath);

$controllerSource = file_get_contents(dirname(__DIR__) . '/app/Controllers/LocationController.php');
$routesSource = file_get_contents(dirname(__DIR__) . '/public/index.php');
$assert(is_string($controllerSource) && !str_contains($controllerSource, 'GooglePlaces') && !str_contains($controllerSource, 'Wikimedia'), 'gallery controller contains no external photo-provider calls');
$assert(is_string($routesSource) && str_contains($routesSource, '/photos/upload') && str_contains($routesSource, '/photos/view') && str_contains($routesSource, '/photos/delete'), 'manual upload, view, and delete routes are registered');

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
$schema = file_get_contents(dirname(__DIR__) . '/database/schema.sql');
$assert(is_string($schema) && str_contains($schema, 'CREATE TABLE IF NOT EXISTS manual_photos') && preg_match('/^CREATE TABLE (?!IF NOT EXISTS)/m', $schema) === 0, 'schema adds manual photo metadata using only idempotent table creation');

if ($failures !== []) {
    fwrite(STDERR, 'FAIL (' . count($failures) . '/' . $tests . '): ' . implode('; ', $failures) . PHP_EOL);
    exit(1);
}
echo "PASS: {$tests} assertions\n";
