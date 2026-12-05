<?php
use Placefolio\Core\Security;
$location = is_array($location ?? null) ? $location : [];
$googleProviderStatus = is_array($googleProviderStatus ?? null) ? $googleProviderStatus : ['enabled' => false, 'reasons' => []];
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
  <meta name="description" content="Galeri sementara untuk foto yang tersedia melalui sumber resmi berdasarkan lokasi Google Maps.">
  <title><?= Security::escape($pageTitle ?? 'Galeri lokasi — Placefolio') ?></title>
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
      <p class="eyebrow"><span class="eyebrow-line"></span> PENCARIAN LOKASI</p>
      <h1><?= Security::escape($title) ?></h1>
      <p class="location-summary"><?= Security::escape(is_string($location['message'] ?? null) ? $location['message'] : 'Tautan ini menjadi referensi lokasi; foto belum diminta.') ?></p>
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
    <?php if (!empty($location['latitude']) && !empty($location['longitude'])): ?><span class="status-separator" aria-hidden="true">/</span><span><?= Security::escape((string) $location['latitude']) ?>, <?= Security::escape((string) $location['longitude']) ?></span><?php endif; ?>
  </div>

  <section class="photo-section" aria-labelledby="photo-heading">
    <div class="photo-section-heading">
      <div><p class="eyebrow">KOLEKSI FOTO</p><h2 id="photo-heading">Foto yang tersedia</h2></div>
      <span class="source-label">SUMBER RESMI SAJA</span>
    </div>
    <div class="provider-row">
      <div class="provider-description">
        <?php if (!empty($googleProviderStatus['enabled']) && !empty($persistenceAvailable) && is_string($projectId ?? null)): ?>
          <?php if (is_string($location['place_id'] ?? null) && $location['place_id'] !== ''): ?>
            <p>Hasil Places API hanya akan diminta setelah kamu memilih tombol ini. Foto tampil sementara dengan atribusi; tidak tersedia untuk disimpan atau diunduh di Placefolio.</p>
          <?php else: ?>
            <p>Tautan ini tidak menyertakan Place ID yang dapat digunakan. Tidak ada permintaan foto ke Google yang dikirim.</p>
          <?php endif; ?>
        <?php elseif (empty($persistenceAvailable)): ?>
          <p>Proyek belum tersimpan. Foto Places hanya dapat diminta pada proyek sementara yang tersimpan dengan sesi anonim.</p>
        <?php else: ?>
          <p>Penyedia foto resmi belum diaktifkan oleh pemilik aplikasi. Tidak ada permintaan foto yang dikirim.</p>
        <?php endif; ?>
      </div>
      <?php if (!empty($googleProviderStatus['enabled']) && !empty($persistenceAvailable) && is_string($projectId ?? null) && is_string($location['place_id'] ?? null) && $location['place_id'] !== ''): ?>
        <button type="button" class="google-load-button" id="load-google-photos" data-project-id="<?= Security::escape($projectId) ?>" data-csrf="<?= Security::escape($csrfToken ?? '') ?>">Muat foto Places</button>
      <?php endif; ?>
    </div>
    <div class="gallery-count-row"><p><span id="visible-photo-count">0</span> foto terlihat</p><span id="gallery-result-state">Belum ada permintaan foto</span></div>
    <div class="google-photo-results" id="google-photo-results" aria-live="polite" aria-busy="false">
      <div class="gallery-empty-state" id="initial-gallery-state">
        <div class="empty-mark" aria-hidden="true"><span></span><i></i></div>
        <p class="eyebrow">GALERI SEMENTARA</p>
        <h3>Foto belum dimuat.</h3>
        <p>Hasil hanya muncul jika sumber foto resmi tersedia dan permintaan berhasil. Placefolio tidak menampilkan gambar contoh.</p>
      </div>
      <div class="photo-grid" id="google-photo-grid" aria-label="Foto lokasi dari Google Places"></div>
    </div>
    <p class="no-filter-results" id="no-filter-results" hidden>Tidak ada foto yang cocok dengan filter ini.</p>
    <div class="gallery-controls" id="gallery-controls" hidden>
      <label class="gallery-search-label" for="photo-filter">Filter atribusi</label>
      <input id="photo-filter" type="search" placeholder="Cari nama atribusi" autocomplete="off">
      <label class="gallery-sort-label" for="photo-sort">Urutkan</label>
      <select id="photo-sort"><option value="source">Urutan sumber</option><option value="attribution">Atribusi A–Z</option></select>
      <label class="select-all-control"><input type="checkbox" id="select-all-photos" disabled> <span>Pilih semua yang terlihat</span></label>
      <span class="selection-count" id="selection-count" aria-live="polite">Belum ada foto dipilih</span>
    </div>
    <p class="display-only-note">Pilihan hanya berlaku di halaman ini. Semua foto dari Places API bersifat <strong>tampil saja</strong>; tidak ada fitur penyimpanan atau unduhan.</p>
  </section>

  <details class="source-details"><summary>Tentang sumber, privasi, dan masa berlaku</summary>
    <p>Tautan Maps dibaca secara lokal tanpa membuka atau memperluas short link. Jika diaktifkan pemilik, Places API (New) hanya dipanggil setelah klik. Placefolio tidak meminta teks ulasan, komentar, atau profil reviewer.</p>
    <p>Places API dapat mengembalikan foto terkait suatu lokasi, tetapi tidak menjamin foto tersebut khusus foto yang dilampirkan pada ulasan pelanggan. Setiap foto ditampilkan bersama atribusi dan tautan sumber yang diberikan API. Foto dan nama resource tidak disimpan ke database maupun disk aplikasi.</p>
    <p>Proyek terikat pada sesi anonim browser ini dan berakhir maksimal tujuh hari. Job cleanup host harus berjalan agar data proyek yang kedaluwarsa benar-benar dihapus.</p>
    <p><a href="<?= Security::escape($mapsUrl) ?>" target="_blank" rel="noopener noreferrer">Buka lokasi di Google Maps</a></p>
  </details>
</main>
<dialog class="photo-preview-dialog" id="photo-preview-dialog" aria-labelledby="photo-preview-caption">
  <form method="dialog"><button type="submit" class="preview-close" aria-label="Tutup pratinjau">Tutup</button></form>
  <img id="photo-preview-image" alt="">
  <p id="photo-preview-caption"></p>
</dialog>
<footer class="site-footer"><span>© <?= date('Y') ?> Placefolio</span><span><a href="/terms">Syarat penggunaan</a><a href="/privacy">Kebijakan privasi</a></span></footer>
</body>
</html>
