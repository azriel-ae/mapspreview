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

  <h2>Foto yang diunggah manual</h2>
  <p>Foto hanya masuk ke Placefolio jika Anda memilih dan mengunggah file sendiri. File yang didukung adalah JPG, PNG, dan WebP. Foto disimpan pada folder server yang tidak dapat diakses langsung dari web root, sedangkan nama file, ukuran, keterangan, dan waktu unggah disimpan pada basis data. Akses galeri dibatasi pada sesi browser yang membuat proyek; Placefolio tidak menyediakan akun pengguna.</p>
  <p>Proyek dan foto bersifat sementara. Data dapat dihapus oleh job cleanup setelah masa berlaku proyek hingga tujuh hari berakhir. Unduh salinan ke perangkat Anda jika ingin menyimpannya lebih lama. Sebelum mengunggah, pastikan Anda memiliki hak atau izin untuk menyimpan file tersebut.</p>

  <h2>Tautan Google Maps</h2>
  <p>Placefolio membaca bagian yang tertanam pada URL Maps secara lokal. Server tidak membuka tautan yang dikirim, tidak mengambil foto dari Google Maps, dan tidak mengirim permintaan foto atau koordinat ke Google maupun Wikimedia. Jika Anda menekan tautan untuk membuka listing, browser Anda akan mengakses Google Maps dan tunduk pada <a href="https://policies.google.com/privacy" rel="noopener noreferrer" target="_blank">Kebijakan Privasi Google</a>. Placefolio tidak meminta akun Google, API key, atau billing Google Cloud.</p>

  <h2>Cookie dan pihak ketiga</h2>
  <p>Cookie sesi diperlukan untuk membatasi akses ke galeri anonim. Placefolio tidak memasang pelacak iklan. Tidak ada gambar pihak ketiga yang dimuat otomatis; Google Maps hanya dibuka jika Anda memilih tautan eksternal.</p>

  <h2>Penghapusan</h2>
  <p>Data proyek sementara akan terhapus ketika masa retensinya berakhir dan job cleanup berjalan. Jika Anda perlu menghapus sesi lebih cepat, hapus cookie situs; sesi yang kehilangan cookie tidak dapat dipulihkan melalui akun pengguna karena akun tidak tersedia.</p>
  <p class="permission-note">Kebijakan ini perlu ditinjau operator sebelum layanan publik diluncurkan dan disesuaikan dengan konfigurasi hosting aktual.</p>
</main>
<footer class="site-footer"><span>© <?= date('Y') ?> Placefolio</span><a href="/terms">Syarat penggunaan</a></footer>
</body>
</html>
