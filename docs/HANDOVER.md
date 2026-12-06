# Serah-terima Placefolio

Placefolio mempertahankan PHP Native, custom MVC, PDO/MySQL, dan HTML/CSS/vanilla JavaScript. Produk tetap berorientasi pada foto yang dilampirkan pada review Google Maps, tetapi belum ada provider yang dapat mengumpulkan dan mengunduh foto tersebut secara sah dari URL publik sembarang. Implementasi aktif memvalidasi URL secara lokal, membuat proyek anonim sementara, dan menampilkan empty state yang jujur. Tidak ada Google Maps API, scraping, upload manual, foto dummy, review text, reviewer identity, atau download.

## Menjalankan lokal

Gunakan PHP 8.3+ dengan `pdo_mysql` dan `mbstring`, serta MySQL 8+. Jangan menimpa `.env` lokal. Jika belum ada, gunakan `cp -n .env.example .env`, kemudian atur database development. Jalankan `php bin/migrate.php --check`, lalu `php bin/migrate.php`. Jalankan `php -S 127.0.0.1:8080 -t public public/index.php` dan buka `http://127.0.0.1:8080`. Tidak diperlukan Docker, API key, login Google, atau hosting yang disediakan proyek ini.

Jadwalkan `php bin/cleanup.php` harian dan monitor `php bin/storage-report.php`. Untuk deployment publik gunakan DB user least-privilege, HTTPS, document root `public/`, dan konfigurasi session persisten.

## Foto/provider

`PhotoCollectionProviderInterface` dan `PhotoProviderRegistry` menyediakan ekstensi modular; registry default kosong. Provider masa depan perlu membuktikan akses per lokasi, hak tampil dan hak unduh per item, atribusi, retensi, serta scope kredensial. Jangan menambahkan tombol download berdasarkan keberadaan `thumbnailUrl` saja. Lihat `docs/PHOTO-SOURCE-OPTIONS.md` untuk temuan GBP API dan alternatif.

## Proteksi database dan legacy

`.env` lokal tidak diubah. Semua migrasi dan tes database selama pekerjaan ini diarahkan hanya ke disposable `placefolio_test`; guard `APP_ENV=test` menolak target efektif lain sebelum membuka PDO dan mengonfirmasi `SELECT DATABASE()`. Jangan pernah mengarahkan test ke database aplikasi `maps`.

Migrasi hanya menjalankan `CREATE TABLE IF NOT EXISTS`; tidak ada `ALTER` atau `DROP`. Tabel/BLOB dan `storage/manual-photos/` dari instalasi lama tetap utuh dan tidak dipakai aplikasi baru. Cleanup menahan expired project/session yang terkait baris legacy untuk mencegah cascade otomatis. Backup sebelum operator membersihkan data legacy manual.

## Tes aktual

- `php tests/run.php`: 37 assertions lulus.
- `php bin/migrate.php --check`: delapan definisi create-if-missing lulus.
- Migrasi ke `placefolio_test`: delapan definisi diperiksa tanpa mengubah tabel yang sudah ada.
- `php tests/integration_mysql.php`: 14 assertions lulus untuk isolasi sesi, registry kosong, rate limit, report, dan cleanup.
- `bash tests/http_smoke.sh`: lulus untuk CSRF, resolve lokal, empty gallery, endpoint foto lama 404, isolasi sesi, dan cleanup.
- Chromium/Playwright: landing dan hasil resolve aktual pada 390×844, 768×1024, 1280×800, dan 1440×960 tanpa overflow, uncaught JS error, kontrol upload/download, atau request eksternal.

Tidak ada live request/foto Google. `docs/PROGRESS.md` mencatat hasil lebih lengkap serta bagian yang tetap terblokir.
