<?php
use Placefolio\Core\Security;
?><!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#f4f2ec">
  <title>Syarat Penggunaan — Placefolio</title>
  <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
  <link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<header class="site-header"><a class="brand" href="/" aria-label="Placefolio beranda"><img src="/assets/brand.svg" alt="Placefolio" width="176" height="38"></a><a class="back-link" href="/">← Beranda</a></header>
<main class="gallery-shell legal-copy">
  <p class="eyebrow">PLACEFOLIO</p>
  <h1>Syarat penggunaan</h1>
  <p>Placefolio membantu membaca informasi yang tertanam di tautan Google Maps dan menampilkan foto dari sumber resmi apabila pemilik aplikasi mengaktifkan integrasi yang sesuai. Placefolio tidak melakukan scraping, tidak mengakses akun Google, serta tidak mengambil teks ulasan atau profil reviewer.</p>

  <h2>Penggunaan foto</h2>
  <p>Foto Places API yang mungkin ditampilkan hanya bersifat sementara. Placefolio menampilkan atribusi dan tautan sumber yang disediakan API, tetapi tidak mengarsipkan foto atau menyediakan tombol simpan maupun unduh. Pengguna tidak boleh menganggap akses tampilan sebagai lisensi untuk menyalin atau menggunakan kembali foto.</p>
  <p>Places API dapat mengembalikan foto terkait lokasi, tetapi tidak menjamin foto yang hanya dilampirkan pada ulasan pelanggan. Placefolio tidak menegaskan bahwa setiap foto yang terlihat berasal dari ulasan.</p>

  <h2>Tautan Google Maps dan layanan pihak ketiga</h2>
  <p>Informasi lokasi dibaca dari URL yang Anda tempel. Tautan pendek dikenali, tetapi tidak dibuka otomatis. Jika Anda memilih untuk membuka listing, browser Anda akan terhubung ke Google Maps dan tunduk pada <a href="https://cloud.google.com/maps-platform/terms" rel="noopener noreferrer" target="_blank">Ketentuan Google Maps Platform</a> serta <a href="https://policies.google.com/privacy" rel="noopener noreferrer" target="_blank">Kebijakan Privasi Google</a>. Placefolio tidak menjamin semua informasi lokasi dapat dibaca dari URL.</p>
  <p>Akses proyek sementara diikat pada cookie sesi anonim. Proyek berakhir maksimal setelah tujuh hari dan dapat dihapus ketika job cleanup host berjalan. Tidak ada akun atau pemulihan proyek berbasis login.</p>

  <h2>Ketersediaan dan konfigurasi</h2>
  <p>Places API bersifat opsional, tidak aktif secara default, dan dapat menimbulkan biaya bagi pemilik aplikasi. Batas request aplikasi bukan plafon biaya. Ketersediaan foto bergantung pada konfigurasi, quota, billing, jaringan, Place ID, dan respons layanan Google. Pemilik aplikasi bertanggung jawab atas pengaturan integrasi, atribusi, dan kepatuhan ketentuan platform.</p>
  <p class="permission-note">Dokumen ini adalah informasi produk dan bukan nasihat hukum. Operator situs perlu meninjau kecukupan syarat ini sebelum peluncuran publik.</p>
</main>
<footer class="site-footer"><span>© <?= date('Y') ?> Placefolio</span><a href="/privacy">Kebijakan privasi</a></footer>
</body>
</html>
