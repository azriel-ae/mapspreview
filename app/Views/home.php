<?php
use Placefolio\Core\Security;
?><!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f4f2ec">
  <meta name="description" content="Baca tautan Google Maps secara lokal. Placefolio tidak mengklaim mengumpulkan foto ulasan tanpa sumber berizin.">
  <title><?= Security::escape($pageTitle ?? 'Placefolio — pencarian lokasi') ?></title>
  <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
  <link rel="manifest" href="/assets/site.webmanifest">
  <link rel="stylesheet" href="/assets/app.css">
  <script src="/assets/app.js" defer></script>
</head>
<body class="landing-page">
<header class="site-header">
  <a class="brand" href="/" aria-label="Placefolio beranda"><img src="/assets/brand.svg" alt="Placefolio" width="176" height="38"></a>
  <span class="header-note">Baca tautan lokasi secara lokal</span>
</header>
<main class="landing-shell">
  <section class="hero-copy" aria-labelledby="headline">
    <p class="eyebrow"><span class="eyebrow-line"></span> TAUTAN LOKASI · TANPA API MAPS</p>
    <h1>Mulai dari sebuah <em>tempat.</em></h1>
    <p class="hero-description">Tempel tautan Google Maps. Placefolio membaca nama, Place ID, atau koordinat yang tertanam di link dan membuat proyek sementara. Sumber foto ulasan yang memenuhi syarat belum terhubung, jadi Placefolio tidak mengklaim dapat mengambil atau mengunduh foto.</p>
    <form class="location-form" method="post" action="/resolve" novalidate>
      <input type="hidden" name="_csrf" value="<?= Security::escape($csrfToken ?? '') ?>">
      <label for="maps-url">Tautan Google Maps</label>
      <div class="input-row">
        <input id="maps-url" name="maps_url" type="url" inputmode="url" autocomplete="url" placeholder="https://www.google.com/maps/place/…" maxlength="2048" value="<?= Security::escape($mapsUrl ?? '') ?>" required aria-describedby="maps-url-hint">
        <button type="submit"><span data-button-label>Periksa tautan</span><span class="button-arrow" aria-hidden="true">↗</span></button>
      </div>
      <?php if (!empty($error)): ?><p class="form-error" id="maps-url-hint" role="alert"><?= Security::escape($error) ?></p><?php else: ?><p class="input-hint" id="maps-url-hint">Gunakan tautan HTTPS Google Maps. Short link dikenali, tetapi tidak dibuka otomatis.</p><?php endif; ?>
      <p class="loading-message" role="status" hidden>Memvalidasi dan membaca informasi yang ada di tautan…</p>
    </form>
    <div class="how-it-works">
      <p class="eyebrow">CARA KERJA</p>
      <ol class="steps">
        <li><span class="step-number">01</span><p>Tempel link lokasi</p></li>
        <li><span class="step-number">02</span><p>Placefolio membaca URL tanpa membuka link</p></li>
        <li><span class="step-number">03</span><p>Lihat status sumber foto tanpa gambar contoh</p></li>
      </ol>
    </div>
  </section>
  <aside class="hero-aside" aria-label="Batas sumber foto">
    <div class="map-study" aria-hidden="true">
      <svg viewBox="0 0 500 350" role="presentation" focusable="false">
        <path d="M-30 83C58 64 77 127 153 112S257 49 324 82s104 55 207 15M-23 177c64-18 109 33 173 16s103-68 168-38 112 43 204 16M-32 272c88-12 117 26 184 4s93-58 153-39 102 57 222 26M93-30c-3 82 40 100 26 164s-41 98-6 232M251-20c-12 57 37 97 18 157s-59 99-19 238M412-10c-27 64 18 99 0 156s-46 92-20 214"/>
        <path class="route-line" d="M93 285c25-43 47-57 72-65 38-13 41-56 85-61 42-5 47-45 82-50"/>
        <circle class="map-point" cx="332" cy="109" r="7"/><circle class="map-point map-point-small" cx="164" cy="220" r="4"/>
      </svg>
      <div class="map-label">TAUTAN → LOKASI</div>
      <img class="map-pin" src="/assets/mark.svg" alt="" width="54" height="54">
      <span class="map-coordinate">TANPA LOGIN · RETENSI MAKS. 7 HARI</span>
    </div>
    <div class="aside-note"><span class="note-rule"></span><p>Tidak ada Google Maps API, scraping, atau upload manual. Placefolio tidak mengambil foto review sampai sumber dan hak aksesnya benar-benar tersedia.</p></div>
    <p class="quiet-note">Saat ini tidak ada foto yang ditampilkan atau dapat diunduh.</p>
  </aside>
</main>
<footer class="site-footer"><span>© <?= date('Y') ?> Placefolio</span><span><a href="/terms">Syarat penggunaan</a><a href="/privacy">Kebijakan privasi</a></span></footer>
</body>
</html>
