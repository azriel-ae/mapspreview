<?php
use Placefolio\Core\Security;
$location = is_array($location ?? null) ? $location : [];
$photoProviderStatus = is_array($photoProviderStatus ?? null) ? $photoProviderStatus : [
    'available' => false,
    'provider' => null,
    'message' => 'Belum ada sumber foto yang berizin dan terhubung.',
];
$title = is_string($location['display_name'] ?? null) && $location['display_name'] !== ''
    ? $location['display_name']
    : (is_string($location['name'] ?? null) ? $location['name'] : 'Lokasi dari Google Maps');
$mapsUrl = is_string($location['canonical_url'] ?? null) && $location['canonical_url'] !== ''
    ? $location['canonical_url']
    : (is_string($location['submitted_url'] ?? null) ? $location['submitted_url'] : '/');
$expiresAt = is_string($projectExpiresAt ?? null) ? $projectExpiresAt : null;
$formattedExpiry = $expiresAt !== null ? strtotime($expiresAt) : false;
?><!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f4f2ec">
  <meta name="description" content="Placefolio membaca tautan Google Maps secara lokal dan menampilkan status sumber foto secara jujur.">
  <title><?= Security::escape($pageTitle ?? 'Lokasi sementara — Placefolio') ?></title>
  <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
  <link rel="manifest" href="/assets/site.webmanifest">
  <link rel="stylesheet" href="/assets/app.css">
  <link rel="stylesheet" href="/assets/gallery.css">
  <script src="/assets/app.js" defer></script>
</head>
<body class="gallery-page">
<header class="site-header">
  <a class="brand" href="/" aria-label="Placefolio beranda"><img src="/assets/brand.svg" alt="Placefolio" width="176" height="38"></a>
  <a class="back-link" href="/">← Cari lokasi lain</a>
</header>
<main class="gallery-shell"<?= is_string($projectId ?? null) ? ' data-project-id="' . Security::escape($projectId) . '"' : '' ?>>
  <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="/">Placefolio</a><span aria-hidden="true">/</span><span>Lokasi</span></nav>
  <section class="location-heading">
    <div class="location-heading-main">
      <p class="eyebrow"><span class="eyebrow-line"></span> TAUTAN LOKASI</p>
      <h1><?= Security::escape($title) ?></h1>
      <p class="location-summary"><?= Security::escape(is_string($location['message'] ?? null) ? $location['message'] : 'Informasi ini dibaca dari tautan yang ditempel; identitas listing tidak diverifikasi lewat jaringan.') ?></p>
    </div>
    <a class="maps-open-link" href="<?= Security::escape($mapsUrl) ?>" target="_blank" rel="noopener noreferrer">Buka Google Maps <span aria-hidden="true">↗</span></a>
  </section>
  <div class="project-status" aria-label="Status proyek sementara">
    <span class="status-dot" aria-hidden="true"></span>
    <?php if (!empty($persistenceAvailable) && $formattedExpiry !== false): ?>
      <span>Proyek sementara · berakhir <time datetime="<?= Security::escape(date(DATE_ATOM, $formattedExpiry)) ?>"><?= Security::escape(date('j M Y, H:i', $formattedExpiry)) ?></time></span>
    <?php else: ?>
      <span>Pratinjau saja · proyek belum tersimpan karena basis data tidak tersedia</span>
    <?php endif; ?>
    <?php if (isset($location['latitude'], $location['longitude']) && is_numeric($location['latitude']) && is_numeric($location['longitude'])): ?><span class="status-separator" aria-hidden="true">/</span><span><?= Security::escape((string) $location['latitude']) ?>, <?= Security::escape((string) $location['longitude']) ?></span><?php endif; ?>
  </div>

  <section class="photo-section" aria-labelledby="photo-heading">
    <div class="photo-section-heading">
      <div><p class="eyebrow">KOLEKSI FOTO</p><h2 id="photo-heading">Foto yang dilampirkan pada ulasan</h2></div>
      <span class="source-label">TIDAK ADA SUMBER AKTIF</span>
    </div>
    <div class="provider-row">
      <div class="provider-description">
        <p><?= Security::escape(is_string($photoProviderStatus['message'] ?? null) ? $photoProviderStatus['message'] : 'Belum ada sumber foto yang berizin dan terhubung.') ?></p>
      </div>
    </div>
    <div class="gallery-count-row"><p><span id="visible-photo-count">0</span> foto tersedia</p><span id="gallery-result-state">Belum ada sumber foto aktif</span></div>
    <div class="google-photo-results" id="google-photo-results" aria-live="polite" aria-busy="false">
      <div class="gallery-empty-state" id="initial-gallery-state">
        <div class="empty-mark" aria-hidden="true"><span></span><i></i></div>
        <p class="eyebrow">GALERI BELUM TERHUBUNG</p>
        <h3>Belum ada foto untuk ditampilkan.</h3>
        <p>Placefolio tidak membuat foto contoh atau mengambil gambar dari preview Maps. Tidak ada foto yang dikumpulkan atau tersedia untuk diunduh.</p>
      </div>
      <div class="photo-grid" id="google-photo-grid" aria-label="Foto ulasan yang dikumpulkan"></div>
    </div>
  </section>

  <details class="source-details"><summary>Tentang sumber, privasi, dan masa berlaku</summary>
    <p>Tautan Maps dibaca secara lokal. Placefolio tidak menghubungi Google untuk mencari atau membuka lokasi, tidak mengikuti short link, dan tidak memanggil Google Maps API. Link hanya dapat menyebutkan nama, koordinat, atau Place ID; isi tersebut bukan verifikasi bahwa listing telah cocok.</p>
    <p>Riset menemukan Business Profile API memiliki field media yang terkait langsung ke review, tetapi akses API memerlukan persetujuan Google serta OAuth untuk lokasi yang dikelola akun operator. Ketentuan yang diperiksa tidak memberikan hak umum untuk mengunduh atau menyalin foto pelanggan. Karena itu provider tersebut belum diaktifkan; tidak ada teks ulasan atau identitas reviewer yang dikumpulkan.</p>
    <p>Proyek terikat pada sesi anonim browser ini dan berakhir maksimal tujuh hari. Job cleanup host harus berjalan agar data proyek yang kedaluwarsa benar-benar dihapus.</p>
    <p><a href="<?= Security::escape($mapsUrl) ?>" target="_blank" rel="noopener noreferrer">Buka lokasi di Google Maps</a></p>
  </details>
</main>
<footer class="site-footer"><span>© <?= date('Y') ?> Placefolio</span><span><a href="/terms">Syarat penggunaan</a><a href="/privacy">Kebijakan privasi</a></span></footer>
</body>
</html>
