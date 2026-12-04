<?php
use Placefolio\Core\Security;
$location = is_array($location ?? null) ? $location : [];
$manualPhotos = is_array($manualPhotos ?? null) ? $manualPhotos : [];
$title = $location['display_name'] ?? null;
$mapsUrl = is_string($location['canonical_url'] ?? null) && $location['canonical_url'] !== ''
    ? $location['canonical_url']
    : (is_string($location['submitted_url'] ?? null) ? $location['submitted_url'] : '/');
$formatBytes = static function (int $bytes): string {
    if ($bytes >= 1_048_576) return number_format($bytes / 1_048_576, 1, ',', '.') . ' MB';
    return number_format(max(1, $bytes) / 1024, 0, ',', '.') . ' KB';
};
?><!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f7f7f3">
  <title><?= Security::escape($pageTitle ?? 'Galeri lokasi — Placefolio') ?></title>
  <link rel="stylesheet" href="/assets/app.css">
  <link rel="stylesheet" href="/assets/manual-gallery.css">
</head>
<body>
<header class="site-header"><a class="brand" href="/" aria-label="Placefolio beranda"><span class="brand-mark" aria-hidden="true">P</span><span>placefolio</span></a><a class="back-link" href="/">← Lokasi baru</a></header>
<main class="gallery-shell">
  <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="/">Placefolio</a><span>/</span><span>Galeri lokasi</span></nav>
  <section class="location-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> RUANG KURASI SEMENTARA</p>
    <h1><?= Security::escape(is_string($title) && $title !== '' ? $title : 'Lokasi dari Google Maps') ?></h1>
    <p class="location-summary"><?= Security::escape(is_string($location['message'] ?? null) ? $location['message'] : 'Tautan lokasi disimpan sebagai referensi. Placefolio tidak mengambil foto dari Google Maps.') ?></p>
    <div class="location-tags">
      <?php if (isset($location['latitude'], $location['longitude']) && is_numeric($location['latitude']) && is_numeric($location['longitude'])): ?><span><?= Security::escape((string) $location['latitude']) ?>, <?= Security::escape((string) $location['longitude']) ?></span><?php endif; ?>
      <?php if (!empty($location['place_id'])): ?><span>Place ID terbaca dari tautan</span><?php endif; ?>
      <span><?= !empty($persistenceAvailable) ? 'Sesi ini • retensi hingga 7 hari' : 'Pratinjau saja • database belum dikonfigurasi' ?></span>
    </div>
  </section>

  <section class="manual-upload-panel" aria-labelledby="upload-title">
    <div class="manual-upload-heading">
      <div><p class="eyebrow">TAMBAHKAN FOTO SENDIRI</p><h2 id="upload-title">Unggah foto yang berizin</h2></div>
      <a class="maps-reference-link" href="<?= Security::escape($mapsUrl) ?>" target="_blank" rel="noopener noreferrer">Buka Google Maps ↗</a>
    </div>
    <p class="upload-intro">Placefolio tidak mengakses galeri foto Google Maps. Pilih file foto dari perangkatmu jika kamu memiliki hak atau izin untuk menyimpannya.</p>
    <?php if (is_string($uploadMessage ?? null) && $uploadMessage !== ''): ?><p class="upload-message" role="status"><?= Security::escape($uploadMessage) ?></p><?php endif; ?>
    <?php if (!empty($persistenceAvailable) && is_string($projectId ?? null) && preg_match('/^[a-f0-9]{32}$/', $projectId)): ?>
      <form class="manual-upload-form" method="post" action="/photos/upload" enctype="multipart/form-data">
        <input type="hidden" name="_csrf" value="<?= Security::escape($csrfToken ?? '') ?>">
        <input type="hidden" name="project_id" value="<?= Security::escape($projectId) ?>">
        <label class="file-label" for="photo-file">Pilih foto <span>JPG, PNG, atau WebP · maksimal 8 MB</span></label>
        <input id="photo-file" name="photo" type="file" accept="image/jpeg,image/png,image/webp" required>
        <label class="caption-label" for="photo-caption">Keterangan (opsional)</label>
        <input id="photo-caption" name="caption" type="text" maxlength="180" placeholder="Contoh: dekorasi area depan">
        <label class="rights-check"><input type="checkbox" name="rights_confirmed" value="1" required><span>Saya memiliki hak atau izin untuk menyimpan file foto ini.</span></label>
        <button type="submit" class="upload-button">Tambahkan ke galeri</button>
      </form>
      <p class="upload-limit-note">Maksimal 30 foto dan total 100 MB per galeri. Galeri sementara dapat kedaluwarsa setelah 7 hari; unduh salinanmu jika ingin menyimpannya lebih lama.</p>
    <?php else: ?>
      <p class="upload-message">Unggah manual tersedia setelah MySQL dikonfigurasi dan tabel aplikasi dibuat dengan <code>php bin/migrate.php</code>.</p>
    <?php endif; ?>
  </section>

  <section class="gallery-toolbar"><div><p class="eyebrow">GALERI MANUAL</p><h2><?= count($manualPhotos) ?> foto tersimpan</h2></div><span class="source-label">UNGGAHAN KAMU</span></section>
  <?php if ($manualPhotos === []): ?>
  <section class="empty-gallery" aria-labelledby="empty-title">
    <div class="empty-illustration" aria-hidden="true"><span class="photo-frame frame-back"></span><span class="photo-frame frame-front"><i></i><b></b></span><span class="empty-spark spark-a">✳</span><span class="empty-spark spark-b">✳</span></div>
    <p class="eyebrow">BELUM ADA UNGGAHAN</p>
    <h2 id="empty-title">Galeri siap untuk foto pilihanmu.</h2>
    <p>Buka listing Google Maps untuk meninjau foto secara langsung. Tambahkan di sini hanya file yang memang kamu punya hak untuk simpan.</p>
    <a class="text-link" href="<?= Security::escape($mapsUrl) ?>" target="_blank" rel="noopener noreferrer">Tinjau listing di Google Maps <span aria-hidden="true">↗</span></a>
  </section>
  <?php else: ?>
  <section class="manual-photo-grid" aria-label="Foto yang diunggah manual">
    <?php foreach ($manualPhotos as $photo):
      $photoId = is_string($photo['id'] ?? null) ? $photo['id'] : '';
      $photoCaption = is_string($photo['caption'] ?? null) && $photo['caption'] !== '' ? $photo['caption'] : (is_string($photo['original_name'] ?? null) ? $photo['original_name'] : 'Foto unggahan');
      $viewUrl = '/photos/view?id=' . rawurlencode($photoId);
      ?>
      <article class="manual-photo-card">
        <a class="manual-photo-preview" href="<?= Security::escape($viewUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="Buka foto penuh: <?= Security::escape($photoCaption) ?>">
          <img src="<?= Security::escape($viewUrl) ?>" alt="<?= Security::escape($photoCaption) ?>" loading="lazy">
        </a>
        <div class="manual-photo-info">
          <h3><?= Security::escape($photoCaption) ?></h3>
          <p><?= Security::escape($formatBytes((int) ($photo['byte_size'] ?? 0))) ?> · diunggah manual</p>
          <div class="manual-photo-actions">
            <a href="<?= Security::escape($viewUrl . '&download=1') ?>">Unduh salinan</a>
            <?php if (!empty($persistenceAvailable) && is_string($projectId ?? null)): ?>
            <form method="post" action="/photos/delete">
              <input type="hidden" name="_csrf" value="<?= Security::escape($csrfToken ?? '') ?>">
              <input type="hidden" name="project_id" value="<?= Security::escape($projectId) ?>">
              <input type="hidden" name="photo_id" value="<?= Security::escape($photoId) ?>">
              <button type="submit" class="delete-photo-button">Hapus</button>
            </form>
            <?php endif; ?>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <details class="source-details"><summary>Cara kerja dan penyimpanan</summary>
    <p>Tautan Maps hanya diparsing di perangkat server untuk membaca informasi yang tertanam di URL. Placefolio tidak mengunjungi atau mengikis halaman Google Maps, tidak mengirim permintaan foto ke Google maupun Wikimedia, dan tidak meminta login Google.</p>
    <p>Foto yang kamu unggah disimpan di folder privat server di luar web root. File yang didukung adalah JPG, PNG, dan WebP, maksimal 8 MB per foto, 30 foto, dan 100 MB per galeri. Unduh salinan ke perangkatmu untuk penyimpanan jangka panjang. Data galeri mengikuti masa berlaku workspace sementara dan dapat dihapus oleh tugas cleanup setelah 7 hari.</p>
    <p><a href="<?= Security::escape($mapsUrl) ?>" target="_blank" rel="noopener noreferrer">Buka tautan lokasi</a> · <a href="<?= Security::escape(is_string($location['submitted_url'] ?? null) ? $location['submitted_url'] : '#') ?>" target="_blank" rel="noopener noreferrer">Lihat tautan asli</a></p>
  </details>
</main>
<footer class="site-footer"><span>© <?= date('Y') ?> Placefolio</span><span><a href="/terms">Syarat penggunaan</a> · <a href="/privacy">Kebijakan privasi</a></span></footer>
</body>
</html>
