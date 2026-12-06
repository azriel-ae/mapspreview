# Keamanan dan rencana pengujian

## Kontrol aktif

Cookie sesi memakai `HttpOnly`, `SameSite=Lax`, strict mode, dan `Secure` pada production/HTTPS; token anonim di-hash sebelum disimpan ke MySQL. Akses proyek dicocokkan dengan session hash serta expiry. POST `/resolve` memerlukan CSRF. Rate limiter berlaku per sesi/route.

Resolver hanya menerima HTTPS dan host/path Google Maps yang diizinkan, menolak userinfo, membatasi panjang input, dan tidak melakukan DNS/HTTP fetch. Short link tidak diekspansi. Prepared statements PDO, escaping HTML, security headers, CSP terbatas, serta `Cache-Control: no-store` untuk proyek menjadi kontrol tambahan. Tidak ada request foto keluar aplikasi; endpoint `/maps-photos` tidak lagi terdaftar.

Tidak ada API key, OAuth refresh token, foto, teks review, atau identitas reviewer yang disimpan oleh versi aktif. `PhotoProviderRegistry` default kosong. Provider masa depan wajib membuktikan akses lokasi dan hak foto; hanya item yang memiliki hak unduh eksplisit boleh menyediakan URL unduhan. Registry sendiri tidak memberi izin legal.

Migrasi tidak melakukan `ALTER` atau `DROP`. Cleanup mendeteksi baris legacy dan mengecualikan proyek/sesi yang terkait foto lama dari cascade delete. Production document root harus `public/`; `.env`, source, database export, dan storage legacy tidak boleh disajikan sebagai file statis.

## Batas operasional

Tautan yang lolos validasi hanya menunjukkan format URL yang diterima; ia tidak membuktikan listing atau kepemilikan. Tidak ada scraping, akun Google, browser automation, bypass CAPTCHA/rate limit, atau URL foto tersembunyi. Ketersediaan dan hak unduh foto review masih terblokir sampai ada provider yang cocok dan izin yang terdokumentasi.

## Suite pengujian

`php tests/run.php` mencakup parsing URL, short link no-follow, host/scheme/userinfo/length, validasi koordinat, registry tanpa provider, retensi maksimal tujuh hari, ketiadaan route upload/foto, schema idempotent, migration non-destruktif, dan empty state galeri.

`php tests/integration_mysql.php` hanya boleh memakai database disposable `placefolio_test`. Tes mencakup ownership/session isolation, expiry, registry kosong tanpa photo request, rate limit, report, dan cleanup termasuk perlindungan relasi legacy. `bash tests/http_smoke.sh` juga hanya untuk `placefolio_test`; smoke mencakup CSRF, parsing POST, empty gallery, endpoint foto yang telah dihapus (404), session isolation, dan cleanup.

Pada `APP_ENV=test`, koneksi database menolak nama efektif dari `DATABASE_URL` atau konfigurasi diskrit jika bukan `placefolio_test`, lalu mengonfirmasi `SELECT DATABASE()` sebelum mengembalikan PDO. Integration/HTTP suite mengulang pemeriksaan target sebelum write. Jangan arahkan migrasi/test ke database aplikasi `maps`. Jalankan lint semua PHP, pemeriksaan static tool bila tersedia, dan uji halaman pada desktop/tablet/mobile. Hanya laporkan hasil yang benar-benar dijalankan.
