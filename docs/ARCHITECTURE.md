# Arsitektur Placefolio

Placefolio adalah modular monolith PHP Native 8.3+ dengan front controller, MVC ringan, view PHP, PDO/MySQL, CSS dan JavaScript vanilla. Stack dan struktur proyek yang ada dipertahankan.

## Alur request

1. Landing mengirim URL Maps melalui POST `/resolve` dengan CSRF. `LocationResolver` menerima host/path yang diizinkan, membaca label/Place ID/koordinat dari string URL, dan tidak melakukan HTTP atau DNS.
2. Bila database tersedia, `ProjectRepository` membuat proyek sementara yang terikat ke hash token sesi anonim. Query akses mencocokkan proyek dengan session hash dan expiry. Default lifetime 7 hari, dibatasi 1–7 hari.
3. Galeri menampilkan hanya informasi yang terbaca, masa berlaku, dan link eksternal ke Maps. Jika tidak ada database, halaman menyatakan bahwa ini hanya preview dan tidak menyimpan proyek.
4. Jika semua gate Places API lolos dan URL berisi Place ID, tombol eksplisit mengirim POST `/maps-photos` dengan CSRF. Controller memverifikasi sesi dan kepemilikan proyek, menerapkan rate limit, lalu provider mereservasi setiap panggilan pada `provider_monthly_usage` sebelum transport.
5. `GooglePlacesPhotoProvider` meminta hanya field `photos,googleMapsUri`, mendapatkan URI media serta atribusi, lalu mengembalikan hasil sementara. Bytes gambar dan resource name tidak disimpan di database, filesystem, atau respons frontend. Browser menampilkan gambar melalui URL Google yang diberikan provider.
6. Seleksi, filter, sort, dan preview hanya hidup di DOM/browser halaman saat ini. Tidak ada operasi download, ZIP, upload, atau persist pilihan.

## Sumber foto dan ketentuan

Provider default nonaktif sampai `GOOGLE_PLACES_ENABLED`, persetujuan pemilik, API key server-side, batas request positif, billing/quota, dan kontrol biaya diatur operator. Request limit adalah angka call aplikasi, bukan batas mata uang. Places API mengembalikan foto terkait lokasi dan tidak menjamin hasil khusus foto review pelanggan. UI mempertahankan branding, atribusi author yang disediakan API, dan sumber Maps. Tidak ada `reviews` field atau data profil reviewer yang dikumpulkan.

Respons endpoint menggunakan `Cache-Control: no-store`. Foto browser dimuat langsung dari Google CDN; aplikasi tidak menjamin perilaku cache perangkat/browser atau CDN pihak ketiga.

## Schema dan legacy

Schema baru hanya membuat tabel sesi, workspace/proyek, lokasi, rate logs, provider request usage, cleanup, dan activity logs. `migrate.php` hanya menjalankan `CREATE TABLE IF NOT EXISTS`; tidak ada `ALTER` atau `DROP`. Tabel generik dan `manual_photos` dari instalasi terdahulu tidak disentuh migrasi. Aplikasi baru tidak membaca/mengubah alur foto manual.

Cleanup menghapus proyek baru yang expired. Jika schema instalasi lama memiliki `manual_photos`, cleanup mengecualikan proyek dan sesi yang masih terkait baris legacy agar FK cascade tidak menghapus data foto tanpa persetujuan operator. Ini dapat membuat proyek lama bertahan melewati tujuh hari sampai operator membuat backup lalu memutuskan tindakan manual. Folder `storage/manual-photos/` juga tidak diubah oleh command baru. Storage report mengukur database/proyek/request serta melaporkan keberadaan legacy tanpa menghapusnya.

## Keamanan dan operasi

- Cookie sesi HttpOnly, SameSite, dan Secure pada production; ID sesi tidak masuk URL.
- CSRF untuk POST `/resolve` dan `/maps-photos`; rate limit per sesi dan route.
- Prepared statements, escaping HTML, security headers, CSP host image Google terbatas, `Cache-Control: no-store` untuk proyek/provider.
- Parser tidak fetch URL pengguna sehingga endpoint resolve tidak menjadi SSRF proxy.
- Production document root harus `public/`; `.env` dan storage privat berada di luar web root.
- Sediakan daily host scheduler untuk `php bin/cleanup.php`; cek exit status dan storage report.

Terms dan Privacy memberi tahu proses lokal, sesi, retensi, serta integrasi pihak ketiga. Dokumen kebijakan tetap perlu ditinjau operator sebelum layanan publik.
