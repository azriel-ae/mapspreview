<?php
use Placefolio\Core\Security;
?><!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Kebijakan Privasi — Placefolio</title>
  <link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<header class="site-header"><a class="brand" href="/"><span class="brand-mark">P</span><span>placefolio</span></a><a class="back-link" href="/">← Beranda</a></header>
<main class="gallery-shell legal-copy">
  <p class="eyebrow">PLACEFOLIO</p>
  <h1>Kebijakan privasi</h1>
  <p>Placefolio tidak meminta akun atau password pengguna. Untuk menjaga sesi anonim, situs menyimpan cookie sesi HttpOnly yang berisi pengenal acak. Cookie digunakan untuk membatasi akses proyek ke sesi yang membuatnya dan berakhir ketika sesi browser berakhir.</p>

  <h2>Data yang diproses</h2>
  <p>Jika basis data dikonfigurasi, tautan Maps yang dikirim, informasi yang dapat diparsing darinya, pengenal sesi dalam bentuk hash, dan catatan penggunaan teknis dapat disimpan sementara untuk mengoperasikan proyek. Proyek serta workspace ditetapkan dengan retensi tujuh hari sejak aktivitas terakhir; berakhirnya retensi dan pembersihan fisik bergantung pada konfigurasi job cleanup host.</p>

  <h2>Pencarian Wikimedia Commons (mode default)</h2>
  <p>Jika operator tidak mengaktifkan mode Google Places dan tautan Maps menyertakan koordinat, server Placefolio mengirim koordinat tersebut ke API publik Wikimedia Commons untuk mencari berkas foto tergeotag di sekitar titik. Saat mode Google Places aktif, Placefolio tidak mengirim koordinat ke Commons dan tidak mencampur hasil Commons sebagai fallback. Placefolio tidak mengirimkan kata sandi atau cookie sesi ke Wikimedia. Jika foto Commons ditampilkan, browser Anda memuat thumbnail langsung dari server Wikimedia; server tersebut dapat menerima alamat IP, informasi browser, dan referrer sesuai pengaturan browser. Lihat <a href="https://foundation.wikimedia.org/wiki/Policy:Privacy_policy" rel="noopener noreferrer" target="_blank">Kebijakan Privasi Wikimedia</a>.</p>
  <p>Placefolio hanya menampilkan hasil Commons yang memiliki atribusi pembuat, halaman sumber, serta metadata lisensi yang dikenali. File gambar dan metadata tidak disimpan ke basis data Placefolio. Foto Commons bukan foto ulasan Google Maps, dan posisi geotag tidak menjamin bahwa foto menunjukkan lokasi atau POI yang sama.</p>

  <h2>Google Places API (opsional, mode eksklusif)</h2>
  <p>Jika operator mengaktifkan integrasi resmi Google Places API, Place ID yang tersedia pada tautan dan permintaan foto yang diperlukan dikirim ke Google melalui server Placefolio. Dalam mode ini Placefolio hanya menggunakan Google Places; hasil Commons tidak dicampur dan tidak menjadi fallback jika konfigurasi, kuota, atau API gagal. Placefolio tidak melakukan scraping. Browser dapat memuat URL pratinjau gambar dari host Google. Google dapat menerima alamat IP dan data permintaan sebagaimana dijelaskan dalam <a href="https://policies.google.com/privacy" rel="noopener noreferrer" target="_blank">Kebijakan Privasi Google</a>. Foto tidak disimpan oleh Placefolio; API tidak menjamin semua foto pelanggan yang tampak pada ulasan Google Maps tersedia. Kunci API tetap di server dan tidak disisipkan ke halaman.</p>
  <p>Integrasi tersebut nonaktif secara default. Pemakaian memerlukan API key dan billing Google Cloud aktif. Permintaan foto dapat dikenai biaya jika kuota gratis akun telah terpakai; batas lokal Placefolio tidak dapat mengetahui pemakaian pada proyek lain di akun billing yang sama.</p>

  <h2>Cookie dan pihak ketiga</h2>
  <p>Cookie sesi diperlukan untuk fungsi dasar. Dalam mode default, situs dapat meminta Wikimedia Commons melakukan pencarian dan browser dapat memuat thumbnail langsung dari Wikimedia. Google hanya menerima permintaan dan konten foto saat operator mengaktifkan integrasi resmi Google. Placefolio tidak memasang pelacak iklan pada versi ini.</p>

  <h2>Penghapusan</h2>
  <p>Data proyek sementara akan terhapus ketika masa retensinya berakhir dan job cleanup berjalan. Jika Anda perlu menghapus sesi lebih cepat, hapus cookie situs; sesi yang kehilangan cookie tidak dapat dipulihkan melalui akun pengguna karena akun tidak tersedia.</p>
  <p class="permission-note">Kebijakan ini perlu ditinjau operator sebelum layanan publik diluncurkan dan disesuaikan dengan konfigurasi hosting aktual.</p>
</main>
<footer class="site-footer"><span>© <?= date('Y') ?> Placefolio</span><a href="/terms">Syarat penggunaan</a></footer>
</body>
</html>
