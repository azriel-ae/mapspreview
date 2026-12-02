<?php
use Placefolio\Core\Security;
?><!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f7f7f3">
  <title><?= Security::escape($pageTitle ?? 'Placefolio') ?></title>
  <meta name="description" content="Susun foto berdasarkan lokasi dengan sumber dan izin yang jelas.">
  <link rel="stylesheet" href="/assets/app.css">
  <script src="/assets/app.js" defer></script>
</head>
<body>
<header class="site-header">
  <a class="brand" href="/" aria-label="Placefolio beranda"><span class="brand-mark" aria-hidden="true">P</span><span>placefolio</span></a>
  <span class="header-note">A place, remembered well.</span>
</header>
<main class="landing-shell">
  <section class="hero-copy" aria-labelledby="headline">
    <p class="eyebrow"><span class="eyebrow-line"></span> TEMPAT MENJADI CERITA</p>
    <h1 id="headline">Mulai dari sebuah <em>tempat.</em></h1>
    <p class="hero-description">Tempel tautan Google Maps untuk menyiapkan ruang kurasi foto. Kami hanya menampilkan gambar dari sumber yang jelas dan menghormati izin penggunaannya.</p>
    <form class="location-form" method="post" action="/resolve" novalidate>
      <input type="hidden" name="_csrf" value="<?= Security::escape($csrfToken ?? '') ?>">
      <label for="maps-url">Tautan Google Maps</label>
      <div class="input-row">
        <input id="maps-url" name="maps_url" type="url" inputmode="url" autocomplete="url" placeholder="https://maps.google.com/..." maxlength="2048" required>
        <button type="submit"><span>Cari lokasi</span><span class="button-arrow" aria-hidden="true">↗</span></button>
      </div>
      <?php if (!empty($error)): ?><p class="form-error" role="alert"><?= Security::escape($error) ?></p><?php else: ?><p class="input-hint">Tautan lengkap memberi hasil terbaik. Tautan pendek tidak dibuka otomatis.</p><?php endif; ?>
      <p class="loading-message" role="status" hidden>Memeriksa tautan…</p>
    </form>
    <div class="how-it-works">
      <p class="eyebrow">SINGKAT DAN TRANSPARAN</p>
      <div class="steps">
        <div><span class="step-number">01</span><p>Tempel link lokasi</p></div>
        <div><span class="step-number">02</span><p>Tinjau detail yang terbaca</p></div>
        <div><span class="step-number">03</span><p>Jelajahi sumber yang diizinkan</p></div>
      </div>
    </div>
  </section>
  <aside class="hero-aside" aria-label="Informasi tentang Placefolio">
    <div class="aside-art" aria-hidden="true"><span class="art-ring ring-one"></span><span class="art-ring ring-two"></span><span class="art-pin"><span></span></span><span class="art-coordinate">37°33'59.0"N<br>126°58'41.0"E</span></div>
    <div class="aside-note"><span class="note-rule"></span><p>Preview bukan berarti izin unduh. Setiap foto harus membawa atribusi dan hak penggunaan yang terverifikasi.</p></div>
    <p class="quiet-note">Tanpa login. Tanpa scraping. Tanpa janji foto yang tidak tersedia.</p>
  </aside>
</main>
<footer class="site-footer"><span>© <?= date('Y') ?> Placefolio</span><span><a href="/terms">Syarat penggunaan</a> · <a href="/privacy">Kebijakan privasi</a></span></footer>
</body>
</html>
