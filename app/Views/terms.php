<?php
use Placefolio\Core\Security;
?><!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Syarat Penggunaan — Placefolio</title>
  <link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<header class="site-header"><a class="brand" href="/"><span class="brand-mark">P</span><span>placefolio</span></a><a class="back-link" href="/">← Beranda</a></header>
<main class="gallery-shell legal-copy">
  <p class="eyebrow">PLACEFOLIO</p>
  <h1>Syarat penggunaan</h1>
  <p>Placefolio membantu membaca tautan lokasi dan menampilkan pratinjau foto melalui sumber yang telah dikonfigurasi secara sah. Placefolio tidak mengambil foto dengan scraping, tidak melewati login atau proteksi teknis, dan tidak mengizinkan pengunduhan atau redistribusi foto Google Maps.</p>

  <h2>Foto Wikimedia Commons (mode default)</h2>
  <p>Jika operator tidak mengaktifkan mode Google Places dan tautan mencakup koordinat, Placefolio dapat mencari foto berkas yang geotag-nya berada dalam radius pencarian. Foto tersebut berasal dari Wikimedia Commons, bukan dari ulasan Google, dan kedekatan koordinat tidak menjamin kesesuaian visual dengan tempat yang dicari. Pembuat, halaman file, dan nama lisensi ditampilkan bila metadata yang diperlukan tersedia.</p>
  <p>Placefolio membuka halaman file Commons untuk opsi unduh; penggunaan ulang harus mengikuti lisensi yang tercantum pada halaman tersebut. Pemeriksaan otomatis Placefolio hanya menerima metadata pembuat dan lisensi yang dikenali, tetapi bukan jaminan hukum atau editorial bahwa setiap berkas bebas dari semua klaim pihak ketiga. Periksa halaman sumber sebelum memakai atau mengubah foto.</p>

  <h2>Sumber Google Places (opsional, mode eksklusif)</h2>
  <p>Jika integrasi Google Places API diaktifkan oleh operator situs, Placefolio hanya memakai foto dari API resmi Google: hasil Commons tidak dicampur dan tidak menjadi fallback ketika Google gagal. Foto ditampilkan sesuai kebijakan Google Maps Platform, termasuk atribusi Google Maps dan atribusi pembuat jika disediakan. API tidak menjamin semua foto yang pelanggan lampirkan pada ulasan Google Maps tersedia. Tautan gambar bersifat pratinjau sementara; jangan menyalin, menyimpan, atau menggunakan ulang gambar di luar layanan yang diizinkan.</p>
  <p>Penggunaan layanan Google Maps Platform juga tunduk pada <a href="https://cloud.google.com/maps-platform/terms" rel="noopener noreferrer" target="_blank">Ketentuan Google Maps Platform</a> dan <a href="https://policies.google.com/privacy" rel="noopener noreferrer" target="_blank">Kebijakan Privasi Google</a>.</p>

  <h2>Penggunaan layanan</h2>
  <p>Anda hanya boleh mengirim tautan yang memang ingin Anda tinjau. Akses ke proyek anonim dapat hilang jika cookie sesi dihapus atau data sementara berakhir. Placefolio dapat membatasi permintaan untuk melindungi layanan. Foto Commons dapat tidak tersedia atau tidak relevan untuk suatu titik; cakupan foto bergantung pada kontribusi dan geotag berkas.</p>

  <h2>Ketersediaan dan akurasi</h2>
  <p>Placefolio tidak menjamin bahwa suatu lokasi memiliki foto yang tersedia atau bahwa setiap foto yang tampak di Google Maps akan dikembalikan oleh API. Penggunaan konten tunduk pada hak, atribusi, dan kebijakan sumber masing-masing.</p>
  <p class="permission-note">Dokumen ini adalah informasi produk dan bukan nasihat hukum. Operator situs perlu memeriksa kecukupan syarat ini sebelum peluncuran publik.</p>
</main>
<footer class="site-footer"><span>© <?= date('Y') ?> Placefolio</span><a href="/privacy">Kebijakan Privasi</a></footer>
</body>
</html>
