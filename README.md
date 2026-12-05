# Placefolio

Placefolio adalah aplikasi PHP Native untuk mencari foto terkait lokasi dari tautan Google Maps melalui sumber resmi yang dikonfigurasi pemilik aplikasi. Pengguna menempelkan tautan, Placefolio membaca komponen URL secara lokal, lalu membuat proyek anonim sementara. Jika Places API (New) diaktifkan, foto dapat diminta atas tindakan pengguna dan ditampilkan sementara bersama atribusi.

Aplikasi tidak melakukan scraping, tidak mengikuti short link otomatis, tidak membaca teks ulasan atau profil reviewer, dan tidak menyimpan atau menyediakan unduhan foto Places. API tidak menjamin hasilnya khusus foto pelanggan yang dilampirkan pada ulasan. Tanpa konfigurasi API, Placefolio tetap memvalidasi URL dan membuka tautan Maps atas klik pengguna, tetapi tidak memperoleh foto.

## Fitur

- Validasi URL HTTPS Google Maps melalui allowlist host dan parsing lokal untuk label, Place ID, serta koordinat yang tertanam. Resolver tidak mengirim HTTP/DNS request dan tidak memperluas tautan pendek.
- Proyek sementara tanpa akun, terikat pada sesi anonim HttpOnly dan isolasi hash sesi. Retensi proyek/sesi baru dibatasi maksimal tujuh hari.
- Provider Google Places API (New) server-side yang default nonaktif. Provider meminta field foto dan URI sumber, tidak meminta `reviews`, menerapkan rate limit dan penghitung request bulanan, serta tidak menyimpan bytes/nama resource foto.
- Galeri transient dengan status loading/error/empty yang jujur, grid foto responsif, atribusi dan tautan sumber, preview, seleksi sementara, filter, dan sortir.
- Job cleanup untuk proyek/session kedaluwarsa serta storage report read-only untuk jumlah proyek, ukuran estimasi database, request provider, dan sisa legacy.

## Batasan penting

Foto hanya diminta bila Place ID terbaca dari URL dan operator telah mengaktifkan semua gate. Foto ditampilkan melalui URL penyedia Google dengan atribusi; Placefolio tidak menyimpan hasilnya dan tidak menyediakan tombol download. Pemilik harus mengatur billing, quota, pembatasan API key, dan budget alert Google Cloud. `GOOGLE_PLACES_MONTHLY_REQUEST_LIMIT` membatasi jumlah request, bukan nilai uang dan bukan jaminan hard cap biaya. Tidak ada request Places API live yang dikirim selama pengembangan/test ini; provider diuji dengan transport mock.

## Menjalankan lokal

Kebutuhan utama: PHP 8.3+ dengan `pdo_mysql` dan `mbstring`; MySQL 8+; Apache `mod_rewrite` atau Nginx/PHP-FPM. Docker tidak diperlukan. phpMyAdmin opsional.

```sh
# Jangan menimpa .env lokal yang sudah ada
cp -n .env.example .env
php bin/migrate.php --check
php bin/migrate.php
php -S 127.0.0.1:8080 -t public public/index.php
```

Buka `http://127.0.0.1:8080`. Atur `.env` lokal dengan DB aplikasi Anda. Root tanpa password hanya layak untuk development di mesin lokal; deployment publik harus memakai akun database terpisah dengan hak minimum, HTTPS, dan environment `APP_ENV=production`. Jangan unggah `.env` ke document root.

Migrasi membuat tabel yang belum ada dengan `CREATE TABLE IF NOT EXISTS`. Migrasi tidak menjalankan `ALTER` atau `DROP`. Tabel/file upload manual dari instalasi sebelumnya sengaja dibiarkan sebagai legacy dan tidak dibaca aplikasi baru. Sebelum operator menghapusnya, lakukan backup dan tinjau data serta foreign key lama. Cleanup mempertahankan proyek kedaluwarsa yang masih terkait baris foto legacy agar cascade lama tidak menghapus data tanpa keputusan operator.

## Konfigurasi Places API (opsional)

Default di `.env.example` selalu nonaktif: `GOOGLE_PLACES_ENABLED=false`, `GOOGLE_PLACES_OWNER_APPROVED=false`, key kosong, dan limit nol. Untuk mengaktifkan, pemilik aplikasi perlu menetapkan key server-side yang dibatasi, persetujuan, `GOOGLE_PLACES_MAX_PHOTOS_PER_PLACE`, serta `GOOGLE_PLACES_MONTHLY_REQUEST_LIMIT` positif. Siapkan billing/quota/budget Google Cloud terlebih dahulu. Pengguna akhir tidak memasukkan API key atau login Google.

Places API mengembalikan foto terkait tempat, bukan jaminan foto khusus review pelanggan. Provider menyertakan atribusi dan tautan Maps dari API. Tidak tersedia unduh melalui Placefolio.

## Tes dan operasi

```sh
php tests/run.php
php bin/migrate.php --check
find app public bin tests -name '*.php' -print0 | xargs -0 -n1 php -l
```

Tes database dan HTTP hanya boleh diarahkan ke database disposable `placefolio_test`, memakai akun terbatas untuk database tersebut. Pada `APP_ENV=test`, lapisan koneksi sendiri menolak target selain `placefolio_test` dan mengonfirmasi `SELECT DATABASE()`; integration/HTTP suite juga memeriksa target efektif termasuk `DATABASE_URL` sebelum write.

```sh
APP_ENV=test DB_NAME=placefolio_test DB_USER=placefolio_test_user DB_PASSWORD='temporary-test-password' php bin/migrate.php
APP_ENV=test DB_NAME=placefolio_test DB_USER=placefolio_test_user DB_PASSWORD='temporary-test-password' php tests/integration_mysql.php
APP_ENV=test DB_NAME=placefolio_test DB_USER=placefolio_test_user DB_PASSWORD='temporary-test-password' bash tests/http_smoke.sh
```

Jangan jalankan tes pada database aplikasi `maps`. Lihat [status dan hasil uji terakhir](docs/PROGRESS.md) dan [petunjuk deployment](docs/DEPLOYMENT.md).

Jalankan `php bin/cleanup.php` setiap hari melalui scheduler host. `php bin/storage-report.php` memberi ringkasan read-only. Retensi maksimal tujuh hari hanya efektif untuk proyek baru jika cleanup benar-benar berjalan; data legacy yang terhubung foto sengaja ditahan sampai operator menangani dengan backup yang sesuai.
