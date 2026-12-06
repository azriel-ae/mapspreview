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
  <p>Placefolio memvalidasi dan membaca komponen yang tertanam pada tautan Google Maps. Saat ini tidak ada provider foto ulasan yang terhubung. Situs tidak memakai Google Maps API, tidak melakukan scraping, tidak mengakses akun Google, tidak mengunggah foto manual, dan tidak mengambil teks ulasan atau identitas reviewer.</p>

  <h2>Foto dan hak penggunaan</h2>
  <p>Placefolio tidak menampilkan foto contoh, tidak mengarsipkan gambar Google, dan tidak menyediakan tombol unduh. Foto yang terlihat di Google Maps tetap tunduk pada hak pemilik konten dan ketentuan sumbernya. Akses ke URL atau pratinjau bukan lisensi untuk menyalin, menyimpan, membagikan, atau menggunakan kembali foto.</p>
  <p>Sumber resmi Business Profile API dapat memberikan media yang terasosiasi dengan review untuk listing yang memang dikelola pengguna API. Namun API memerlukan akses dan OAuth, sedangkan ketentuan yang diperiksa tidak memberi hak umum untuk mengunduh foto pelanggan. Placefolio tidak mengaktifkan sumber tersebut atau mengklaim foto ulasan tersedia.</p>

  <h2>Tautan Google Maps dan layanan pihak ketiga</h2>
  <p>Informasi yang ditempel dibaca secara lokal; tautan pendek tidak dibuka otomatis. Jika Anda memilih untuk membuka listing, browser Anda akan terhubung ke Google Maps dan tunduk pada <a href="https://cloud.google.com/maps-platform/terms" rel="noopener noreferrer" target="_blank">Ketentuan Google Maps Platform</a> serta <a href="https://policies.google.com/privacy" rel="noopener noreferrer" target="_blank">Kebijakan Privasi Google</a>. Placefolio tidak menjamin semua informasi lokasi dapat dibaca dari URL atau bahwa hasil parser mengidentifikasi listing dengan benar.</p>
  <p>Akses proyek sementara diikat pada cookie sesi anonim. Proyek berakhir maksimal setelah tujuh hari dan dapat dihapus ketika job cleanup host berjalan. Tidak ada akun atau pemulihan proyek berbasis login.</p>

  <h2>Ketersediaan</h2>
  <p>Galeri hanya menampilkan foto bila kelak tersedia provider yang terdaftar dan memiliki hak tampilan untuk foto tersebut. Tombol unduh hanya dapat ditambahkan bagi item yang secara khusus memiliki izin unduh yang sesuai. Tidak ada provider seperti itu yang saat ini dikonfigurasi.</p>
  <p class="permission-note">Dokumen ini adalah informasi produk dan bukan nasihat hukum. Operator situs perlu meninjau kecukupan syarat ini sebelum peluncuran publik.</p>
</main>
<footer class="site-footer"><span>© <?= date('Y') ?> Placefolio</span><a href="/privacy">Kebijakan privasi</a></footer>
</body>
</html>
