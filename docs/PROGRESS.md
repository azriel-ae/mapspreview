# Progres Placefolio

## Status produk

Produk tetap menargetkan pengumpulan foto yang dilampirkan pada ulasan Google Maps. Implementasi tidak lagi memakai Google Maps API dan tidak melakukan scraping. Evaluasi resmi menemukan GBP API memiliki field `reviewMediaItems`, tetapi hanya untuk lokasi yang dapat diakses akun ber-OAuth dan project yang disetujui; hak download foto reviewer belum terbukti. Sumber alternatif yang ditinjau juga tidak menyediakan gabungan akses foto review Google dan izin download. Karena itu tidak ada foto yang dikumpulkan, galeri berada pada empty state jujur, dan tidak ada tombol unduh.

Resolver Maps lokal, CSRF, sesi anonim, isolasi proyek, expiry maksimal tujuh hari, cleanup, storage report, Terms/Privacy, serta proteksi database dipertahankan. Ditambahkan kontrak provider modular dengan registry default kosong. Kode/config/route/provider Places aktif telah dihapus. Upload manual tetap tidak tersedia; data/file legacy dari instalasi lama tidak dihapus otomatis.

## Hasil pengujian

- `php tests/run.php`: **PASS, 37 assertions**.
- `php bin/migrate.php --check`: **PASS, 8 definisi create-if-missing**, tanpa `ALTER`/`DROP`.
- `php bin/migrate.php` pada `placefolio_test`: **PASS**, 8 definisi schema diperiksa tanpa mengubah tabel yang sudah ada.
- `php tests/integration_mysql.php`: **PASS, 14 assertions** untuk parsing/project, sesi pemilik vs sesi lain, expiry tujuh hari, registry provider kosong/no photo request, rate limit, storage report, dan cleanup termasuk pengamanan foto legacy.
- `bash tests/http_smoke.sh`: **PASS** untuk CSRF, resolve URL, empty gallery tanpa foto contoh, route foto lama 404, route upload lama 404, isolasi sesi, dan cleanup.
- `php -l` seluruh PHP di `app/`, `public/`, `bin/`, dan `tests/`: **PASS**, tanpa syntax error.
- Chromium/Playwright pada **390×844 mobile, 768×1024 tablet, 1280×800 laptop, dan 1440×960 desktop**: landing serta hasil resolve aktual lulus tanpa horizontal overflow, uncaught JavaScript errors, kontrol upload/download, atau request keluar ke host eksternal.

Setelah cleanup terakhir, tabel fixture `projects`, `anonymous_sessions`, `temporary_workspaces`, dan `api_usage` di `placefolio_test` semuanya berisi **0 baris**. HTTP smoke test kini membersihkan entri rate-limit yang dibuat run-nya sendiri walaupun session FK sudah terlepas.

Semua operasi database test diarahkan eksplisit ke `placefolio_test`; koneksi `APP_ENV=test` menolak target lain dan mengonfirmasi `SELECT DATABASE()`. Kredensial `.env` lokal tidak diubah. Dua percobaan login DB dari pengguna aplikasi ditolak; suite kemudian berjalan melalui autentikasi socket lokal sebagai root OS dengan guard tetap hanya menerima `placefolio_test`. Database `maps` tidak digunakan.

Tidak ada Google API live request, scraping, login/otomasi browser Google, atau foto Google live. Tidak ada foto dummy. Browser test hanya memeriksa halaman tanpa memuat konten gambar. Provider foto dan unduhan individual tetap terblokir sampai ada akses, persetujuan, serta hak per foto yang dapat dibuktikan.

## Legacy instalasi

Migrasi hanya menjalankan `CREATE TABLE IF NOT EXISTS`. Tabel/folder manual foto dari instalasi lama dibiarkan. Cleanup dapat menahan proyek/session legacy yang terkait baris foto lama agar FK cascade tidak menghapus konten tanpa keputusan operator. Backup sebelum pembersihan manual.
