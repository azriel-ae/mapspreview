# Placefolio — Product Requirements

## Tujuan produk

Tujuan Placefolio tetap membantu pemilik memilih foto pelanggan yang dilampirkan pada ulasan Google Maps melalui alur URL → lokasi → galeri → unduhan per foto. Fungsi pengumpulan dan download belum dapat diaktifkan sampai ada provider yang memberi akses ke foto review yang dimaksud dan hak display/download yang sesuai.

## Alur yang saat ini tersedia

1. Pengguna menempelkan tautan HTTPS Google Maps.
2. Server memvalidasi domain/path dan membaca label, koordinat, atau Place ID yang memang tertanam pada URL. Ia tidak membuka link atau melakukan DNS/HTTP lookup.
3. Sistem membuat proyek sementara anonim bila MySQL tersedia dan menampilkan data yang terbaca.
4. Galeri menjelaskan bahwa belum ada provider foto. Pengguna dapat membuka listing melalui link eksternal.
5. Tidak ada request API, scraping, foto placeholder, upload manual, atau tombol download.

## Batas produk

Tidak ada login/registrasi, Google API aktif, browser automation, perluasan short link, bypass proteksi, teks review, komentar, identitas reviewer, foto dummy, file manager, ZIP, atau koleksi permanen. Resolver tidak mengidentifikasi listing secara online; ia hanya membaca komponen teks URL.

Google Business Profile API mempunyai media yang terkait review, tetapi akses hanya untuk akun/proyek yang memperoleh persetujuan dan lokasi yang memang dapat diakses. Hak download foto reviewer belum dibuktikan. Yelp, Tripadvisor, dan Foursquare yang diperiksa tidak menyediakan sumber foto yang terikat pada review Google dengan hak download yang jelas. Detail ada di [PHOTO-SOURCE-OPTIONS.md](PHOTO-SOURCE-OPTIONS.md).

## Temporary project dan keamanan

- Tanpa akun end-user; akses proyek terikat ke sesi anonim dan database menyimpan hash token sesi.
- Masa berlaku proyek baru dibatasi maksimal tujuh hari dan cleanup harus dijadwalkan setiap hari.
- URL tidak valid menampilkan error yang dapat dipahami. Short link dikenali tetapi tidak diikuti otomatis.
- POST `/resolve` memerlukan CSRF; query MySQL memakai PDO prepared statements.
- Hanya host/path Google Maps dalam allowlist diterima. Resolver tidak mengirim request ke URL pengguna.
- Data proyek tidak di-cache; foto tidak diminta dan tidak dipersistenkan.

## Kriteria penerimaan implementasi saat ini

- Landing menempatkan input Maps sebagai tindakan utama dan tidak menawarkan upload.
- Variasi URL yang didukung terparse lokal; scheme/host spoofed/userinfo/URL terlalu panjang ditolak dan koordinat di luar rentang diabaikan.
- Short link dikenali tanpa ekspansi jaringan.
- Halaman lokasi menerangkan source-unavailable dan tidak menampilkan foto contoh, upload, atau download control.
- Provider registry default kosong; tidak ada outbound photo request.
- Proyek diisolasi per sesi, hanya dibuat pada database yang benar saat test, dan dibersihkan sesuai expiry.
- Tidak ada route/controller/service/JS/schema/test aktif untuk upload manual. Legacy dari instalasi lama tidak dihapus otomatis.
- Landing, gallery empty state, legal pages, favicon, dan logo tetap responsif.

## Kriteria sebelum koleksi/download foto diaktifkan

- Provider membuktikan akses legal pada foto yang melekat ke ulasan Google untuk lokasi input.
- Scope persetujuan, kredensial, atribusi, retensi, dan keamanan jelas.
- Hak download dibuktikan per foto, bukan disimpulkan dari URL thumbnail atau kemampuan API menampilkan foto.
- Data yang diproses dibatasi hanya pada foto dan atribusi minimum. Review text dan identitas reviewer tidak diminta, disimpan, atau dilog.
- Test menggunakan mock yang ditandai fixture saja; live test dilakukan hanya setelah akses dan izin sumber valid.
