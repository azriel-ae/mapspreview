<?php
use Placefolio\Core\Security;
?><!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#f4f2ec">
  <title>Kebijakan Privasi — Placefolio</title>
  <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
  <link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<header class="site-header"><a class="brand" href="/" aria-label="Placefolio beranda"><img src="/assets/brand.svg" alt="Placefolio" width="176" height="38"></a><a class="back-link" href="/">← Beranda</a></header>
<main class="gallery-shell legal-copy">
  <p class="eyebrow">PLACEFOLIO</p>
  <h1>Kebijakan privasi</h1>
  <p>Placefolio tidak meminta akun, kata sandi, atau login Google. Situs menggunakan cookie sesi HttpOnly untuk mengikat proyek sementara ke browser anonim yang membuatnya.</p>

  <h2>Data yang diproses</h2>
  <p>Jika database dikonfigurasi, tautan Google Maps yang dikirim dan komponen yang dapat dibaca secara lokal, hash sesi anonim, masa berlaku proyek, serta catatan teknis terbatas dapat disimpan. Proyek dan sesi berakhir paling lama dalam tujuh hari. Penghapusan fisik memerlukan job cleanup host yang berjalan.</p>

  <h2>Tautan Google Maps</h2>
  <p>Placefolio memvalidasi domain dan membaca komponen URL secara lokal. Tautan pendek dikenali tetapi tidak diikuti otomatis. Aplikasi tidak mengirim permintaan jaringan ke URL yang ditempel untuk mencari lokasi, tidak memanggil Google Maps API, dan tidak meminta foto. Jika Anda memilih tautan “Buka Google Maps”, browser Anda mengakses layanan Google dan tunduk pada <a href="https://policies.google.com/privacy" rel="noopener noreferrer" target="_blank">Kebijakan Privasi Google</a>.</p>

  <h2>Foto ulasan dan data reviewer</h2>
  <p>Saat ini tidak ada foto yang dikumpulkan atau ditampilkan. Placefolio tidak mengumpulkan teks ulasan, komentar, nama atau profil reviewer, dan tidak menyediakan unggah manual maupun download foto. Tidak ada foto dummy atau gambar hasil scraping.</p>

  <h2>Cookie dan penghapusan</h2>
  <p>Cookie sesi diperlukan untuk membatasi akses ke proyek anonim. Placefolio tidak memasang pelacak iklan. Proyek akan berakhir maksimal setelah tujuh hari. Jika Anda menghapus cookie situs, sesi tidak dapat dipulihkan karena Placefolio tidak memiliki akun pengguna.</p>
  <p>Untuk rilis publik, operator harus meninjau kebijakan ini agar sesuai dengan konfigurasi host dan persyaratan hukum yang berlaku.</p>
</main>
<footer class="site-footer"><span>© <?= date('Y') ?> Placefolio</span><a href="/terms">Syarat penggunaan</a></footer>
</body>
</html>
