# Keamanan dan rencana pengujian

## Kontrol aktif

Cookie sesi memakai `HttpOnly`, `SameSite=Lax`, strict mode, dan `Secure` pada production/HTTPS; token anonim di-hash sebelum disimpan ke MySQL. Akses proyek dicocokkan dengan session hash serta expiry. Route perubahan `/resolve` dan `/maps-photos` memerlukan CSRF. Rate limiter berlaku per sesi/route, dan provider memiliki penghitung cap aplikasi sebelum setiap outbound request.

Resolver hanya menerima HTTPS dan host/path Google Maps yang diizinkan, menolak userinfo, membatasi panjang input, dan tidak melakukan DNS/HTTP fetch. Short link tidak diekspansi. Prepared statements PDO, escaping HTML, security headers, CSP terbatas, no-store untuk halaman proyek/provider, TLS verification, no redirects, timeout dan batas respons provider menjadi kontrol tambahan.

API key hanya tersedia di server. Provider disabled default dan tidak diminta dari klien jika belum siap. Foto Places dan nama resource tidak dipersistenkan oleh aplikasi. Browser memuat image dari URL Google; cache browser/CDN eksternal mungkin berada di luar kendali server aplikasi.

Migrasi tidak melakukan `ALTER` atau `DROP`. Cleanup mendeteksi baris legacy dan mengecualikan proyek/sesi yang terkait foto lama dari cascade delete otomatis. Production document root harus `public/`; `.env`, source, database export, dan storage legacy tidak boleh disajikan sebagai file statis.

## Batas operasional

`GOOGLE_PLACES_OWNER_APPROVED=true` adalah pengaturan operator, bukan bukti bahwa billing atau hak penggunaan telah siap. Sebelum aktivasi, pemilik harus mengatur key restriction, billing, API quota, budget alert, dan batas penggunaan. Batas call aplikasi bukan hard spending cap. Jangan lakukan live test sebelum key, biaya, dan limit disetujui.

## Suite pengujian

`php tests/run.php` mencakup parsing URL, short link no-follow, host/scheme/userinfo/length, validasi koordinat, provider gate, retensi maksimal tujuh hari, ketiadaan route manual upload, schema idempotent, migration non-destruktif, dan affordance galeri transient.

`php tests/integration_mysql.php` hanya boleh memakai database disposable `placefolio_test`. Tes mencakup ownership/session isolation, expiry, provider mock/no outbound saat disabled, attribution, display-only eligibility, ledger limit, rate limit, report, dan cleanup. `bash tests/http_smoke.sh` juga hanya untuk `placefolio_test`; smoke mencakup CSRF, parsing POST, provider disabled, galeri awal, route media lama 404, session isolation, dan cleanup.

Pada `APP_ENV=test`, koneksi database sendiri menolak nama efektif dari `DATABASE_URL` atau konfigurasi diskrit jika bukan `placefolio_test`, lalu mengonfirmasi `SELECT DATABASE()` sebelum mengembalikan PDO. Integration/HTTP suite mengulang pemeriksaan target sebelum write. Jangan arahkan migrasi/test ke database aplikasi `maps`. Jalankan lint semua PHP, pemeriksaan static tool bila tersedia, dan browser Chromium di mobile/tablet/desktop untuk overflow, console errors, logo/favicon, serta interaksi galeri. Hanya laporkan hasil tes yang benar-benar dijalankan.
