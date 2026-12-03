<?php
use Placefolio\Core\Security;
$location = $location ?? [];
$assets = is_array($assets ?? null) ? $assets : [];
$title = $location['display_name'] ?? null;
$sourceNames = [];
foreach ($assets as $sourceAsset) {
    if (is_array($sourceAsset) && is_string($sourceAsset['source'] ?? null) && $sourceAsset['source'] !== '') $sourceNames[] = $sourceAsset['source'];
}
$sourceSummary = $sourceNames !== [] ? strtoupper(implode(' + ', array_values(array_unique($sourceNames)))) : 'SUMBER FOTO';
?><!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f7f7f3">
  <title><?= Security::escape($pageTitle ?? 'Galeri lokasi — Placefolio') ?></title>
  <link rel="stylesheet" href="/assets/app.css">
  <link rel="stylesheet" href="/assets/commons-gallery.css">
</head>
<body>
<header class="site-header"><a class="brand" href="/" aria-label="Placefolio beranda"><span class="brand-mark" aria-hidden="true">P</span><span>placefolio</span></a><a class="back-link" href="/">← Lokasi baru</a></header>
<main class="gallery-shell">
  <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="/">Placefolio</a><span>/</span><span>Galeri lokasi</span></nav>
  <section class="location-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> RUANG KURASI SEMENTARA</p>
    <h1><?= Security::escape($title ?: 'Lokasi dari Google Maps') ?></h1>
    <p class="location-summary"><?= Security::escape($location['message'] ?? 'Informasi lokasi berhasil dibaca dari tautan.') ?></p>
    <div class="location-tags">
      <?php if (isset($location['latitude'], $location['longitude']) && is_numeric($location['latitude']) && is_numeric($location['longitude'])): ?><span><?= Security::escape((string) $location['latitude']) ?>, <?= Security::escape((string) $location['longitude']) ?></span><?php endif; ?>
      <?php if (!empty($location['place_id'])): ?><span>Place ID terdeteksi</span><?php endif; ?>
      <span><?= !empty($persistenceAvailable) ? 'Tersimpan sementara • 7 hari' : 'Pratinjau sesi ini saja • database belum dikonfigurasi' ?></span>
    </div>
  </section>
  <section class="gallery-toolbar"><div><p class="eyebrow">GALERI</p><h2><?= count($assets) ?> foto tersedia</h2></div><span class="source-label"><?= Security::escape($sourceSummary) ?></span></section>
  <?php if ($assets === []): ?>
  <section class="empty-gallery" aria-labelledby="empty-title">
    <div class="empty-illustration" aria-hidden="true"><span class="photo-frame frame-back"></span><span class="photo-frame frame-front"><i></i><b></b></span><span class="empty-spark spark-a">✳</span><span class="empty-spark spark-b">✳</span></div>
    <p class="eyebrow">BELUM ADA SUMBER FOTO</p>
    <h2 id="empty-title">Ruang ini siap, sumbernya belum.</h2>
    <p><?= Security::escape($providerNotice ?? 'Belum ada sumber foto aktif. Foto hanya ditampilkan melalui sumber yang sah dan berizin.') ?></p>
    <a class="text-link" href="<?= Security::escape($location['canonical_url'] ?? $location['submitted_url'] ?? '/') ?>" target="_blank" rel="noopener noreferrer">Buka lokasi di Google Maps <span aria-hidden="true">↗</span></a>
    <p class="permission-note">Tidak ada tombol unduh karena belum ada foto yang hak pakainya lolos pemeriksaan Placefolio.</p>
  </section>
  <?php else: ?>
  <section class="media-grid" aria-label="Foto lokasi">
    <?php foreach ($assets as $asset):
      $sourceName = is_string($asset['source'] ?? null) ? $asset['source'] : 'Sumber foto';
      $isGoogle = $sourceName === 'Google Maps';
      $sourceReference = $asset['source_reference'] ?? null;
      $sourceParts = is_string($sourceReference) ? parse_url($sourceReference) : false;
      $commonsReference = $sourceName === 'Wikimedia Commons'
          && is_array($sourceParts)
          && ($sourceParts['scheme'] ?? '') === 'https'
          && strtolower((string) ($sourceParts['host'] ?? '')) === 'commons.wikimedia.org';
      $licenseName = is_string($asset['license_name'] ?? null) ? $asset['license_name'] : '';
      $licenseUrl = $asset['license_url'] ?? null;
      $licenseParts = is_string($licenseUrl) ? parse_url($licenseUrl) : false;
      $validLicenseUrl = is_string($licenseUrl) && filter_var($licenseUrl, FILTER_VALIDATE_URL)
          && is_array($licenseParts) && ($licenseParts['scheme'] ?? '') === 'https'
          && in_array(strtolower((string) ($licenseParts['host'] ?? '')), ['creativecommons.org', 'www.creativecommons.org'], true);
      $distanceLabel = '';
      if (is_numeric($asset['distance_m'] ?? null)) {
          $meters = max(0, (float) $asset['distance_m']);
          $distanceLabel = $meters < 1000 ? (string) round($meters) . ' m dari titik pencarian' : number_format($meters / 1000, 1, ',', '.') . ' km dari titik pencarian';
      }
      ?>
      <article class="media-item">
        <img src="<?= Security::escape(is_string($asset['preview_url'] ?? null) ? $asset['preview_url'] : '') ?>" alt="<?= Security::escape(is_string($asset['asset_title'] ?? null) ? $asset['asset_title'] : 'Foto dari ' . $sourceName) ?>" loading="lazy">
        <?php if (is_string($asset['asset_title'] ?? null) && $asset['asset_title'] !== ''): ?><h3 class="asset-title"><?= Security::escape($asset['asset_title']) ?></h3><?php endif; ?>
        <div class="photo-attribution">
          <?php if ($isGoogle): ?><a href="https://maps.google.com" target="_blank" rel="noopener noreferrer" translate="no">Google Maps</a>
          <?php elseif ($commonsReference): ?><a href="<?= Security::escape($sourceReference) ?>" target="_blank" rel="noopener noreferrer">Wikimedia Commons</a>
          <?php else: ?><span><?= Security::escape($sourceName) ?></span><?php endif; ?>
          <?php foreach (($asset['author_attributions'] ?? []) as $author): ?>
            <span class="photo-author">
              <?php if (!empty($author['photo_uri'])): ?><img src="<?= Security::escape($author['photo_uri']) ?>" alt="" loading="lazy"><?php endif; ?>
              <?php if (!empty($author['uri'])): ?><a href="<?= Security::escape($author['uri']) ?>" target="_blank" rel="noopener noreferrer"><?= Security::escape($author['display_name'] ?? 'Kontributor') ?></a><?php else: ?><span><?= Security::escape($author['display_name'] ?? 'Kontributor') ?></span><?php endif; ?>
            </span>
          <?php endforeach; ?>
        </div>
        <?php if ($licenseName !== ''): ?><p class="asset-license">Lisensi: <?php if ($validLicenseUrl): ?><a href="<?= Security::escape($licenseUrl) ?>" target="_blank" rel="noopener noreferrer"><?= Security::escape($licenseName) ?></a><?php else: ?><?= Security::escape($licenseName) ?><?php endif; ?></p><?php endif; ?>
        <?php if ($distanceLabel !== ''): ?><p class="asset-distance"><?= Security::escape($distanceLabel) ?></p><?php endif; ?>
        <?php if ($isGoogle): ?>
          <p class="permission-note">Pratinjau saja · tidak dapat diunduh atau disimpan ulang melalui Placefolio</p>
        <?php elseif (!empty($asset['download_eligible']) && $commonsReference): ?>
          <p class="permission-note">Metadata lisensi lolos pemeriksaan Placefolio. Periksa halaman file untuk konteks dan opsi unduh.</p>
          <a class="commons-file-link" href="<?= Security::escape($sourceReference) ?>" target="_blank" rel="noopener noreferrer">Lihat file dan opsi unduh di Commons <span aria-hidden="true">↗</span></a>
        <?php else: ?>
          <p class="permission-note">Unduhan dinonaktifkan karena izin penggunaan belum terverifikasi.</p>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>
  <details class="source-details"><summary>Detail sumber dan batasan</summary><p>Tautan Google Maps diparsing secara lokal; Placefolio tidak melakukan scraping atau mengikuti short link. Dalam mode default, Commons mencari berkas foto geotag dalam radius 1 km jika koordinat tersedia. Hasil Commons bukan foto ulasan Google dan tidak dijamin menggambarkan POI yang sama; jarak dihitung dari koordinat berkas, yang bisa merupakan posisi kamera.</p><p>Jika operator mengaktifkan Google Places, galeri hanya memakai foto dari API resmi Google: hasil Commons tidak dicampur dan tidak menjadi fallback. API tidak menjamin setiap foto pelanggan yang tampil pada ulasan Google Maps akan tersedia. Foto Google hanya pratinjau dengan atribusi; Placefolio tidak menyimpan atau menyediakan unduhan. Commons hanya menampilkan berkas dengan halaman sumber, pembuat, dan lisensi yang dikenali, dengan opsi unduh dibuka di halaman Commons. Mode Google memerlukan API key, billing, serta batas pemakaian terpisah.</p><p><a href="<?= Security::escape($location['submitted_url'] ?? '#') ?>" target="_blank" rel="noopener noreferrer">Tautan yang dikirim</a></p></details>
</main>
<footer class="site-footer"><span>© <?= date('Y') ?> Placefolio</span><span><a href="/terms">Syarat penggunaan</a> · <a href="/privacy">Kebijakan privasi</a></span></footer>
</body>
</html>
