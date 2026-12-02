<?php
use Placefolio\Core\Security;
$location = $location ?? [];
$title = $location['display_name'] ?? null;
?><!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f7f7f3">
  <title><?= Security::escape($pageTitle ?? 'Galeri lokasi — Placefolio') ?></title>
  <link rel="stylesheet" href="/assets/app.css">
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
      <?php if (!empty($location['latitude']) && !empty($location['longitude'])): ?><span><?= Security::escape((string) $location['latitude']) ?>, <?= Security::escape((string) $location['longitude']) ?></span><?php endif; ?>
      <?php if (!empty($location['place_id'])): ?><span>Place ID terdeteksi</span><?php endif; ?>
      <span><?= !empty($persistenceAvailable) ? 'Tersimpan sementara • 7 hari' : 'Pratinjau sesi ini saja • database belum dikonfigurasi' ?></span>
    </div>
  </section>
  <section class="gallery-toolbar"><div><p class="eyebrow">GALERI</p><h2><?= count($assets ?? []) ?> foto tersedia</h2></div><span class="source-label">SUMBER TERVERIFIKASI</span></section>
  <?php if (empty($assets)): ?>
  <section class="empty-gallery" aria-labelledby="empty-title">
    <div class="empty-illustration" aria-hidden="true"><span class="photo-frame frame-back"></span><span class="photo-frame frame-front"><i></i><b></b></span><span class="empty-spark spark-a">✳</span><span class="empty-spark spark-b">✳</span></div>
    <p class="eyebrow">BELUM ADA SUMBER FOTO</p>
    <h2 id="empty-title">Ruang ini siap, sumbernya belum.</h2>
    <p><?= Security::escape($providerNotice ?? 'Belum ada sumber foto aktif. Foto hanya ditampilkan melalui sumber yang sah dan berizin.') ?></p>
    <a class="text-link" href="<?= Security::escape($location['canonical_url'] ?? $location['submitted_url'] ?? '/') ?>" target="_blank" rel="noopener noreferrer">Buka lokasi di Google Maps <span aria-hidden="true">↗</span></a>
    <p class="permission-note">Tidak ada tombol unduh karena belum ada foto yang hak unduhnya terverifikasi.</p>
  </section>
  <?php else: ?>
  <section class="media-grid" aria-label="Foto lokasi">
    <?php foreach ($assets as $asset): ?>
      <article class="media-item">
        <img src="<?= Security::escape($asset['preview_url']) ?>" alt="Foto dari <?= Security::escape($asset['source']) ?>" loading="lazy">
        <div class="photo-attribution"><a href="https://maps.google.com" target="_blank" rel="noopener noreferrer" translate="no">Google Maps</a>
          <?php foreach (($asset['author_attributions'] ?? []) as $author): ?>
            <span class="photo-author">
              <?php if (!empty($author['photo_uri'])): ?><img src="<?= Security::escape($author['photo_uri']) ?>" alt="" loading="lazy"><?php endif; ?>
              <?php if (!empty($author['uri'])): ?><a href="<?= Security::escape($author['uri']) ?>" target="_blank" rel="noopener noreferrer"><?= Security::escape($author['display_name'] ?? 'Kontributor') ?></a><?php else: ?><span><?= Security::escape($author['display_name'] ?? 'Kontributor') ?></span><?php endif; ?>
            </span>
          <?php endforeach; ?>
        </div>
        <p class="permission-note">Pratinjau saja · tidak dapat diunduh atau disimpan ulang</p>
      </article>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>
  <details class="source-details"><summary>Detail sumber dan batasan</summary><p>Tautan Maps diparsing secara lokal; Placefolio tidak melakukan scraping atau mengikuti short link. Jika operator mengaktifkan Places API, foto diminta dari endpoint resmi dan hanya ditampilkan sebagai pratinjau beratribusi. Tidak semua foto yang tampak di Google Maps dijamin tersedia lewat API.</p><p><a href="<?= Security::escape($location['submitted_url'] ?? '#') ?>" target="_blank" rel="noopener noreferrer">Tautan yang dikirim</a></p></details>
</main>
<footer class="site-footer"><span>© <?= date('Y') ?> Placefolio</span><span><a href="/terms">Syarat penggunaan</a> · <a href="/privacy">Kebijakan privasi</a></span></footer>
</body>
</html>
