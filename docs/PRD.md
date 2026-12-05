# Placefolio — Product Requirements

## Tujuan

Membantu pengunjung memulai pencarian foto dari tautan Google Maps melalui sumber foto yang diizinkan. Pengguna akhir tidak perlu membuat akun, login Google, atau memasukkan API key.

## Alur pengguna

1. Pengguna menempelkan tautan HTTPS Google Maps.
2. Server memvalidasi domain/jalur dan membaca label, koordinat, atau Place ID yang memang tertanam di URL tanpa membuka URL atau melakukan DNS/HTTP lookup.
3. Sistem membuat proyek sementara anonim bila MySQL tersedia dan menampilkan data yang dapat dipastikan dari URL.
4. Pengguna dapat membuka lokasi di Google Maps secara langsung melalui link eksternal.
5. Jika Places API (New) telah diaktifkan oleh pemilik, URL memuat Place ID, dan pengguna menekan tombol muat foto, server meminta foto dengan field mask terbatas.
6. Galeri menampilkan hasil yang benar-benar diterima dengan atribusi dan tautan sumber. Hasil tetap transient; Placefolio tidak menyimpan atau menyediakan download.

## Batas produk

Placefolio tidak menyediakan manual photo upload, file manager, akun, profil, team management, editing, ZIP, atau koleksi permanen. Aplikasi tidak scraping, mengikuti short link, melewati CAPTCHA/autentikasi/rate limit, mengumpulkan review text, komentar, atau profil reviewer, dan tidak membuat foto dummy.

Places API dapat mengembalikan foto terkait lokasi, tetapi tidak menjamin foto khusus yang diunggah pelanggan pada review. Provider meminta foto dan `googleMapsUri`, bukan `reviews`. Foto hanya ditampilkan dengan atribusi dan link sumber; download dan penyimpanan tidak tersedia. Tidak ada klaim bahwa semua foto preview Maps atau foto review tertentu dapat diambil.

## Temporary project dan keamanan

- Tanpa akun; akses proyek terikat ke sesi anonim dan database menyimpan hash token sesi.
- Masa berlaku proyek baru dibatasi maksimal tujuh hari dan cleanup host berjalan setiap hari.
- URL yang tidak valid menampilkan error yang dapat dipahami. Short link dikenali tetapi tidak diikuti otomatis.
- Endpoint POST memerlukan CSRF; route sensitif dibatasi rate limit; query MySQL memakai PDO prepared statements.
- Hanya host/path Google Maps dalam allowlist yang diterima. Resolver tidak mengirim request ke URL pengguna.
- Data proyek dan respons foto tidak boleh dicache; hasil Places tidak dipersistenkan oleh aplikasi.

## Acceptance

- Landing menempatkan input Google Maps sebagai tindakan utama dan tidak menawarkan upload.
- Variasi Maps yang didukung terparse secara lokal; scheme, host spoofed, userinfo, URL terlalu panjang, dan koordinat di luar rentang ditolak/diabaikan aman.
- Short link terdeteksi tanpa ekspansi jaringan.
- Hasil/galeri menyatakan apa yang benar-benar diparse, serta menampilkan status provider disabled, Place ID tidak tersedia, loading, error, empty, atau success secara jujur.
- Provider default disabled; tanpa konfigurasi penuh dan aksi pengguna, tidak ada panggilan API.
- Provider mock mengembalikan foto sementara dengan atribusi dan link sumber, tidak meminta `reviews`, tidak mengekspos nama resource ke UI, dan tidak menyediakan storage/download eligibility.
- Gallery menampilkan grid, preview, seleksi sementara, select/deselect visible, filter, dan sort berdasarkan metadata yang benar-benar tersedia.
- Proyek diisolasi per sesi, tetap dibatasi pada database test yang benar dalam tes, dan dibersihkan sesuai expiry.
- Tidak ada route/controller/service/JS/schema/test aktif untuk menambahkan foto manual; data legacy yang sudah ada tidak dihapus otomatis.
- Landing, galeri, legal pages, favicon, dan logo responsif pada desktop, tablet, dan mobile.
