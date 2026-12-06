# Placefolio

Placefolio mempertahankan alur Google Maps URL → pembacaan lokal → proyek anonim sementara. Tujuan produk tetap mengumpulkan foto yang dilampirkan pada ulasan Google Maps, tetapi saat ini tidak ada sumber yang memenuhi sekaligus akses ke lokasi publik sembarang dan hak unduh foto. Karena itu aplikasi **belum mengambil atau menampilkan foto ulasan** dan tidak membuat galeri palsu.

## Yang tersedia saat ini

- Memvalidasi tautan HTTPS Google Maps melalui allowlist host dan membaca label, Place ID, serta koordinat yang memang tertanam di URL. Resolver tidak mengirim HTTP/DNS request dan tidak memperluas short link; informasi dari URL tidak dianggap verifikasi listing.
- Membuat proyek sementara tanpa login/registrasi, terikat pada sesi anonim HttpOnly dan hash sesi. Retensi proyek/sesi baru dibatasi maksimal tujuh hari.
- Menampilkan halaman galeri dengan status sumber foto yang jujur dan link eksternal untuk membuka Google Maps.
- Menyediakan kontrak `PhotoCollectionProviderInterface` dan registry kosong sebagai titik integrasi provider berizin. Registry default tidak mengirim request dan tidak mengizinkan display/download tanpa provider yang sengaja didaftarkan.
- Menyediakan cleanup proyek expired dan storage report read-only.

Tidak ada integrasi Google Maps API aktif, scraping, otomasi akun Google, teks ulasan, identitas reviewer, upload manual, foto contoh, atau tombol download. Endpoint foto lama telah dihapus. Foto individual hanya boleh ditambahkan jika provider membuktikan hak display dan hak download untuk item tersebut.

## Mengapa belum ada foto

Google Business Profile API mempunyai `reviewMediaItems` yang memang terkait dengan review, tetapi hanya dapat dipakai untuk lokasi yang dapat diakses akun terotorisasi. Akses perlu persetujuan proyek dan OAuth; aturan yang diperiksa tidak memberikan hak umum untuk menyalin atau mengunduh foto pelanggan. Sumber Yelp, Tripadvisor, dan Foursquare yang ditinjau bukan sumber foto yang melekat pada ulasan Google dengan hak unduh yang jelas. Detail dan sumber resmi ada di [evaluasi sumber foto](docs/PHOTO-SOURCE-OPTIONS.md).

## Menjalankan lokal

Kebutuhan utama: PHP 8.3+ dengan `pdo_mysql` dan `mbstring`; MySQL 8+; Apache `mod_rewrite` atau Nginx/PHP-FPM. Docker tidak diperlukan; phpMyAdmin opsional.

```sh
# Jangan menimpa .env lokal yang sudah ada
cp -n .env.example .env
php bin/migrate.php --check
php bin/migrate.php
php -S 127.0.0.1:8080 -t public public/index.php
```

Buka `http://127.0.0.1:8080`. Atur `.env` lokal dengan database aplikasi Anda. Root tanpa password hanya layak untuk development lokal; deployment publik harus memakai akun database terpisah dengan hak minimum, HTTPS, dan `APP_ENV=production`. Jangan unggah `.env` ke document root. Tidak ada API key Google yang perlu dimasukkan.

Migrasi hanya menjalankan `CREATE TABLE IF NOT EXISTS`; tidak menjalankan `ALTER` atau `DROP`. Tabel/file upload manual dari instalasi lama sengaja dibiarkan sebagai legacy dan tidak dibaca aplikasi baru. Cleanup menahan proyek kedaluwarsa yang masih terhubung baris foto legacy. Backup dan tinjau data sebelum menghapus legacy secara manual.

## Tes dan operasi

```sh
php tests/run.php
php bin/migrate.php --check
find app public bin tests -name '*.php' -print0 | xargs -0 -n1 php -l
```

Tes MySQL/HTTP hanya boleh diarahkan ke database disposable `placefolio_test`. Pada `APP_ENV=test`, koneksi aplikasi menolak target selain `placefolio_test` dan mengonfirmasi `SELECT DATABASE()` sebelum write. Contoh:

```sh
APP_ENV=test DB_NAME=placefolio_test DB_USER=placefolio_test_user DB_PASSWORD='temporary-test-password' php bin/migrate.php
APP_ENV=test DB_NAME=placefolio_test DB_USER=placefolio_test_user DB_PASSWORD='temporary-test-password' php tests/integration_mysql.php
APP_ENV=test DB_NAME=placefolio_test DB_USER=placefolio_test_user DB_PASSWORD='temporary-test-password' bash tests/http_smoke.sh
```

Jangan jalankan tes atau migrasi pada database aplikasi `maps`. Lihat [deployment guide](docs/DEPLOYMENT.md), [arsitektur](docs/ARCHITECTURE.md), dan [hasil kerja terbaru](docs/PROGRESS.md).

Jalankan `php bin/cleanup.php` setiap hari melalui scheduler host. `php bin/storage-report.php` memberi ringkasan read-only. Retensi tujuh hari baru efektif jika cleanup benar-benar berjalan; data legacy tetap ditahan sampai operator menanganinya.
