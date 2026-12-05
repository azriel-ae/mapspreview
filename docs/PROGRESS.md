# Progres Placefolio

## Status produk

Arah terbaru diterapkan: Google Maps URL → validasi/parsing lokal → proyek anonim sementara → foto Places on-demand hanya bila sumber resmi diaktifkan operator → galeri transient dengan atribusi.

Manual upload telah dihapus dari route, controller, repository/service, view, JS, schema instalasi baru, konfigurasi, dan suite aktif. Migrator baru tidak menjalankan `ALTER` atau `DROP`. Data lama tidak dihapus; cleanup mengecualikan proyek/sesi yang terkait relasi legacy dan storage report hanya membacanya.

Provider Places API tetap disabled default. Request live tidak pernah dikirim. Provider mock mengembalikan foto transient; halaman tidak memuat foto contoh, tidak mengumpulkan teks review, tidak menawarkan unduh/ZIP, dan tidak menyimpan resource/bytes foto.

## Implementasi

Landing editorial berfokus pada URL Maps dan menampilkan batas parsing secara jujur. Identitas original mencakup logo SVG, mark, varian mono/dark, favicon dan app icon. Galeri memiliki status provider/no Place ID/loading/error/empty/success, atribusi/link sumber, preview, seleksi sementara, filter dan sortir. Session isolation, CSRF, rate limit, retention maksimal tujuh hari, migration non-destruktif, cleanup, dan storage report dipertahankan. Privacy/Terms serta dokumentasi produk, arsitektur, keputusan, deployment, keamanan, dan handover sudah diselaraskan.

## Hasil pengujian final

Tes dijalankan pada PHP 8.3.6, MySQL 8.0.46, Chromium/Playwright. Semua tes database menggunakan hanya `placefolio_test`; koneksi `APP_ENV=test` kini menolak target lain sebelum membuka PDO dan kemudian mengonfirmasi `SELECT DATABASE()`. Uji negatif migrasi dengan `DB_NAME=maps` ditolak sebelum koneksi, sehingga database aplikasi `maps` tidak dipakai.

- `php tests/run.php`: **PASS, 33 assertions**.
- `php bin/migrate.php --check`: **PASS, 8 definisi create-only**, tanpa operasi `ALTER`/`DROP`.
- `php bin/migrate.php` pada `placefolio_test`: **PASS**, delapan definisi diverifikasi; tabel/data yang sudah ada tidak diubah.
- `php tests/integration_mysql.php`: **PASS, 21 assertions** untuk proyek/isolasi sesi, provider mock, request cap dan upstream HTTP 429, rate limit, report, expiry/cleanup. Karena schema test masih memiliki tabel legacy lama, tes juga memastikan cleanup menahan proyek kadaluarsa saat masih direferensikan baris foto legacy, lalu menghapus proyek sesudah fixture itu dibuang.
- `bash tests/http_smoke.sh`: **PASS** untuk CSRF, parsing Maps, galeri transient, provider disabled, endpoint media lama `404`, isolasi sesi, cleanup, dan pembersihan log uji.
- `php -l` untuk seluruh PHP di `app/`, `public/`, `bin/`, dan `tests/`: **PASS**, tanpa syntax error.
- `git diff --check`: **PASS**.
- Chromium browser suite pada **390×844 mobile, 768×1024 tablet, 1280×800 laptop, dan 1440×960 desktop**: landing/disabled-empty state dan galeri mock success lulus tanpa horizontal overflow; logo/favicon dimuat; filter, selection, select-visible, sort, dan buka/tutup preview bekerja; tidak ada kontrol upload/download atau uncaught JavaScript errors. Endpoint API dan URL gambar diintersep oleh Playwright dengan fixture QA sintetis yang dilabel jelas bukan foto nyata.
- PHPStan/Psalm dan Composer tidak tersedia di lingkungan ini; analisis statis melalui tool tersebut **tidak dijalankan**.
- Places API live: **TIDAK DIJALANKAN**. Tidak ada request/foto Google live; seluruh provider validation menggunakan transport/browser mock.

Sesudah suite, baris proyek, sesi, API log, baris foto legacy, dan ledger provider periode berjalan pada `placefolio_test` kembali nol. File `.env` lokal tidak diubah. Tabel legacy kosong di test database tetap ada dan tidak di-drop.

## Legacy

Tabel dan folder dari instalasi terdahulu tidak dihapus otomatis. Data yang masih terkait proyek dapat membuat cleanup menahan proyek/sesi tersebut agar foreign key lama tidak menghapus data tanpa keputusan. Operator perlu membuat backup dan membersihkannya secara manual bila sudah siap.
