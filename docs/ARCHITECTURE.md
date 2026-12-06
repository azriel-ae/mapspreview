# Arsitektur Placefolio

Placefolio adalah modular monolith PHP Native 8.3+ dengan front controller, MVC ringan, view PHP, PDO/MySQL, CSS, dan JavaScript vanilla. Stack dan struktur proyek yang ada dipertahankan.

## Alur request

1. Landing mengirim URL Maps melalui POST `/resolve` dengan CSRF. `LocationResolver` menerima host/path yang diizinkan dan membaca label, Place ID, atau koordinat yang tertanam di string URL tanpa HTTP atau DNS.
2. Jika MySQL tersedia, `ProjectRepository` membuat proyek sementara yang terikat ke hash token sesi anonim. Query akses mencocokkan proyek dengan session hash dan expiry; lifetime baru dibatasi 1–7 hari.
3. Galeri menampilkan informasi yang memang terbaca dari URL, status bahwa sumber foto tidak tersedia, masa berlaku, dan link eksternal untuk membuka Maps. Parsing bukan verifikasi identitas listing.
4. `PhotoCollectionProviderInterface` menentukan kontrak integrasi sumber di masa depan. `PhotoProviderRegistry` default kosong; tidak ada provider yang dapat membuat outbound request atau mengirim gambar ke halaman.
5. Galeri saat ini berada pada empty state yang jujur. Tidak ada upload, download, seleksi foto palsu, atau penyimpanan foto.

## Sumber foto dan batas implementasi

Tidak ada provider aktif. Google Places API (New) telah dihapus karena brief melarang Google Maps API dan API itu tidak menjamin foto yang terlampir pada review tertentu. Google Business Profile API secara teknis mempunyai `reviewMediaItems`, tetapi OAuth dan persetujuan proyek diperlukan, akun harus dapat mengakses listing, dan hak download reviewer media tidak terbukti. Yelp, Tripadvisor, dan Foursquare juga tidak memenuhi kebutuhan foto review Google beserta lisensi unduh yang jelas. Lihat [evaluasi sumber foto](PHOTO-SOURCE-OPTIONS.md).

Setiap provider masa depan wajib membatasi collection ke lokasi yang diizinkan. Ia hanya boleh mengembalikan foto dengan `display_permitted=true`, atribusi yang diperlukan, serta URL unduhan hanya bila `download_permitted=true` untuk item itu. Menambahkan provider berarti memeriksa persetujuan/kredensial dan scope lisensi terlebih dahulu; registry tidak memberi izin dengan sendirinya.

## Schema dan legacy

Schema baru berisi tabel sesi, workspace/proyek, lokasi, rate logs, ledger generik provider, cleanup, dan activity logs. `migrate.php` hanya menjalankan `CREATE TABLE IF NOT EXISTS`; tidak ada `ALTER` atau `DROP`. Tabel dan file foto manual dari instalasi terdahulu tidak disentuh migrasi. Aplikasi baru tidak membaca atau mengubah alur foto manual.

Cleanup menghapus proyek baru yang expired. Jika schema instalasi lama memiliki `manual_photos`, cleanup mengecualikan proyek dan sesi yang masih terkait baris legacy agar FK cascade tidak menghapus data foto tanpa persetujuan operator. Ini dapat membuat proyek lama bertahan melewati tujuh hari sampai operator membuat backup lalu memutuskan tindakan manual. Folder `storage/manual-photos/` juga tidak diubah. Storage report membaca status legacy tanpa menghapusnya.

## Keamanan dan operasi

- Cookie sesi HttpOnly, SameSite, dan Secure pada production; ID sesi tidak masuk URL.
- CSRF dan rate limit melindungi POST `/resolve`. Endpoint lama `/maps-photos` tidak didaftarkan dan mengembalikan 404.
- Prepared statements, escaping HTML, security headers, CSP terbatas, serta `Cache-Control: no-store` untuk proyek.
- Parser tidak mengambil URL pengguna, sehingga endpoint resolve tidak menjadi SSRF proxy.
- Production document root harus `public/`; `.env` dan storage privat berada di luar web root.
- Jadwalkan `php bin/cleanup.php` setiap hari dan pantau exit status serta storage report.

Terms dan Privacy menjelaskan pemrosesan URL lokal, sesi, retensi, dan ketiadaan pengumpulan foto. Operator perlu meninjau dokumen tersebut sebelum rilis publik.
