# Serah-terima Placefolio

Placefolio melanjutkan repository yang ada dan mempertahankan PHP Native, custom MVC, PDO/MySQL, HTML/CSS/vanilla JavaScript. Produk berpusat pada input Google Maps URL dan foto resmi yang ditampilkan sementara; seluruh flow manual upload di aplikasi aktif telah dihapus.

## Menjalankan lokal

Gunakan PHP 8.3+ dengan `pdo_mysql` dan `mbstring`, serta MySQL 8+. Jangan menimpa `.env` lokal. Jika belum ada, gunakan `cp -n .env.example .env`, kemudian atur database development. Jalankan `php bin/migrate.php --check`, lalu `php bin/migrate.php`. Jalankan `php -S 127.0.0.1:8080 -t public public/index.php` dan buka `http://127.0.0.1:8080`. Tidak diperlukan Docker, API key untuk pengguna, login Google, atau hosting yang disediakan proyek ini.

Jadwalkan `php bin/cleanup.php` harian dan monitor `php bin/storage-report.php`. Untuk deployment publik gunakan DB user least-privilege, HTTPS, document root `public/`, dan konfigurasi session persisten.

## Proteksi database dan legacy

`.env` lokal tidak diubah. Semua migrasi/tes database dalam konteks pengujian hanya diarahkan ke disposable `placefolio_test`; saat `APP_ENV=test`, kelas koneksi menolak nama target efektif lain sebelum membuka PDO dan mengonfirmasi `SELECT DATABASE()`. Guard suite mengulang pemeriksaan sebelum write. Jangan pernah mengarahkan test ke database aplikasi `maps`.

Migrasi hanya menjalankan `CREATE TABLE IF NOT EXISTS`; tidak ada `ALTER` atau `DROP`. Tabel/BLOB dan `storage/manual-photos/` dari instalasi lama tetap utuh dan tidak dipakai aplikasi baru. Cleanup menahan expired project/session yang terkait baris legacy untuk mencegah cascade otomatis. Backup sebelum operator membersihkan data legacy manual.

## Integrasi dan verifikasi

API Places default nonaktif. Aktivasi hanya setelah operator menyiapkan API key server-side, persetujuan, billing, quota/key restriction, budget alert, serta request cap. Cap aplikasi bukan plafon uang. Tidak ada request API live yang dikirim selama implementasi; provider diuji dengan transport mock. Places API tidak menjamin foto khusus review pelanggan; UI tidak menyediakan unduh.

Perbarui `docs/PROGRESS.md` hanya dengan hasil tes final yang benar-benar dijalankan. Uji URL resolver, CSRF, session isolation, cap provider mock, cleanup, ketiadaan endpoint manual upload, layout responsive, serta brand assets.
