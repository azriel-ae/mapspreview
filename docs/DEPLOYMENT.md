# Menjalankan lokal dan deployment

Placefolio menggunakan PHP Native 8.3+ dengan PDO MySQL dan `mbstring`, MySQL 8+, custom MVC, HTML/CSS/vanilla JavaScript. Tidak membutuhkan Docker, phpMyAdmin, atau login Google. Repository tidak memilih atau mem-provision host.

## Setup lokal

1. Instal PHP 8.3+ dengan `pdo_mysql` dan `mbstring`; instal/start MySQL 8+.
2. Pertahankan `.env` lokal yang sudah ada. Jika belum ada, jalankan `cp -n .env.example .env` dari root repo agar file lama tidak tertimpa. Isi kredensial database aplikasi lokal Anda.
3. Jalankan preflight, migration, dan server:

   ```sh
   php bin/migrate.php --check
   php bin/migrate.php
   php -S 127.0.0.1:8080 -t public public/index.php
   ```

4. Buka `http://127.0.0.1:8080`. PHP built-in server hanya untuk development.

Akun `root` tanpa password hanya layak untuk development lokal. Server publik perlu user MySQL terpisah dengan hak minimum, password kuat, HTTPS, dan `APP_ENV=production`. phpMyAdmin opsional; tidak menjadi dependency aplikasi. Batasi hak DDL migrasi hanya pada database aplikasi.

`php bin/migrate.php` hanya membuat tabel yang belum ada menggunakan `CREATE TABLE IF NOT EXISTS`. `--check` melakukan pemeriksaan statis schema. Tidak ada `ALTER` atau `DROP`. Instalasi lama dapat memiliki tabel foto manual/BLOB atau file di `storage/manual-photos/`; migration tidak menyentuhnya. Data legacy tidak dipakai alur baru. Backup database dan file sebelum operator melakukan penghapusan manual.

## Environment

Aplikasi membaca environment proses terlebih dahulu, kemudian `.env` root repo. `.env` tidak boleh di-commit atau disajikan dari web. Contoh konfigurasi tersedia di `.env.example`.

| Variabel | Makna |
|---|---|
| `DATABASE_URL` | URL `mysql://`/`mariadb://`; jika diisi, mengesampingkan `DB_*`. URL-encode credential khusus. |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` | Koneksi MySQL. Pisahkan database aplikasi dari database test. |
| `DB_CHARSET`, `DB_SSL_CA`, `DB_SSL_VERIFY_SERVER_CERT` | Charset dan TLS. Jangan matikan verifikasi sertifikat di production. |
| `APP_ENV` | `local` untuk development, `production` untuk host publik, `test` untuk suite test. |
| `APP_SESSION_SECURE` | `false` hanya untuk HTTP localhost; production mewajibkan HTTPS/Secure cookie. |
| `SESSION_TTL_DAYS` | Retensi proyek/session, dijepit pada 1–7 hari. Cleanup harus berjalan agar baris expired terhapus. |
| `RATE_LIMIT_PER_MINUTE` | Batas route per sesi. |
| `GOOGLE_PLACES_ENABLED` | Harus tetap `false` kecuali semua konfigurasi dan persetujuan pemilik telah siap. |
| `GOOGLE_PLACES_OWNER_APPROVED` | Gate persetujuan eksplisit pemilik aplikasi. |
| `GOOGLE_PLACES_API_KEY` | Rahasia server-side; jangan tampilkan di HTML/JavaScript, repo, atau form pengguna. |
| `GOOGLE_PLACES_MAX_PHOTOS_PER_PLACE` | Jumlah maksimum foto yang diminta provider untuk lokasi. |
| `GOOGLE_PLACES_MONTHLY_REQUEST_LIMIT` | Batas jumlah panggilan aplikasi per periode. Nilai 0 menutup pemanggilan; bukan batas mata uang atau pengganti quota/budget Cloud. |

Provider hanya dipanggil setelah pengguna menekan tombol dan URL memiliki Place ID. Sebelum enable, siapkan billing, API restriction, quota, budget alert, dan batas penggunaan Google Cloud. Tidak ada panggilan API live yang dilakukan untuk validasi perubahan ini; integrasi diuji dengan transport mock.

## Data dan cleanup

Schema baru menyimpan anonymous sessions, temporary workspaces/projects, URL lokasi, request logs, request ledger provider, dan data cleanup. Foto Places tidak disimpan ke database atau file lokal. Storage report read-only menghitung perkiraan ukuran data+index MySQL, proyek aktif/expired, workspace/session, request provider bulan ini, serta jejak file/data legacy.

Jadwalkan cleanup harian pada host:

```sh
cd /path/to/mapspreview && php bin/cleanup.php
```

Retensi proyek baru dibatasi maksimal tujuh hari, tetapi data baru benar-benar dihapus hanya jika command ini berjalan. Pada instalasi lama, cleanup secara sengaja tidak menghapus proyek/sesi yang masih mempunyai relasi ke baris `manual_photos`; foreign key lama dapat cascade ke foto legacy. Report akan menunjukkan legacy yang masih ada. Setelah backup dan evaluasi, operator dapat menghapus data/tabel/file lama secara manual. Command ini tidak menghapus file di direktori legacy.

Untuk memeriksa kapasitas dan antrean cleanup:

```sh
php bin/storage-report.php
```

Laporan menghitung database `information_schema` sebagai estimasi data+index, bukan ukuran backup atau overhead semua layer storage host.

## Server publik

Document root wajib `public/`; `app/`, `database/`, `.env`, `storage/`, `tests/`, dan log tidak boleh terjangkau. Apache memerlukan `mod_rewrite`; Nginx/PHP-FPM meneruskan route bukan-file ke `public/index.php`. Aktifkan HTTPS dan `APP_ENV=production`. Pastikan session handler persisten dan shared jika ada lebih dari satu instance. Tambahkan rate limiting/firewall, log rotation, backup, dan pemulihan.

`GET /_health` memeriksa kesiapan database/schema. Atur monitoring host untuk endpoint itu. Tinjau `/terms` dan `/privacy` dengan yurisdiksi, host, dan operator aktual sebelum peluncuran publik.

## Tes sebelum rilis

```sh
php tests/run.php
php bin/migrate.php --check
find app public bin tests -name '*.php' -print0 | xargs -0 -n1 php -l
```

Integration dan HTTP test hanya menggunakan disposable `placefolio_test`. Jika `APP_ENV=test`, lapisan koneksi menolak nama DB efektif dari `DATABASE_URL`/`DB_NAME` yang bukan `placefolio_test`, lalu mengonfirmasi `SELECT DATABASE()` sebelum mengembalikan koneksi; suite juga memeriksa target sebelum write.

```sh
APP_ENV=test DB_NAME=placefolio_test DB_USER=placefolio_test_user DB_PASSWORD='temporary-test-password' php bin/migrate.php
APP_ENV=test DB_NAME=placefolio_test DB_USER=placefolio_test_user DB_PASSWORD='temporary-test-password' php tests/integration_mysql.php
APP_ENV=test DB_NAME=placefolio_test DB_USER=placefolio_test_user DB_PASSWORD='temporary-test-password' bash tests/http_smoke.sh
```

Jangan gunakan `maps` atau database produksi untuk integration test. Periksa browser desktop/tablet/mobile dan jalankan lint/analisis statis yang tersedia sebelum rilis.
