# Progres Placefolio

## Status produk — fitur inti belum selesai

Target tetap mengumpulkan hanya foto yang secara nyata dilampirkan pada review Google Maps, menampilkannya, dan mengizinkan download satu per satu bila sumber mengizinkan. **Fitur inti Placefolio belum selesai.** Belum ada foto review Google Maps live yang ditemukan, diambil, atau ditampilkan.

Pada 6–7 Desember 2026 dievaluasi sepuluh kandidat: Google Business Profile API, Google Places API, preview publik Google Maps, Yelp, Tripadvisor Content API/Terra, Foursquare, SerpApi, Outscraper, Apify, dan DataForSEO. Beberapa layanan pihak ketiga memang menunjukkan URL gambar pada objek review. Namun, sebagian dinyatakan sebagai scraper atau mengambil Google SERP; tidak ditemukan bukti hak yang mencakup penayangan ulang, penyimpanan, dan download foto untuk pengguna Placefolio. Google Business Profile API hanya menjangkau lokasi yang dapat diakses pemilik/pengelola melalui OAuth dan persetujuan proyek; `reviewMediaItems[].thumbnailUrl` tidak memberi izin download otomatis. Google Places API memberikan foto place, bukan bukti foto-review, dan dilarang brief. Yelp/Foursquare/Tripadvisor mengembalikan konten ekosistemnya sendiri, bukan foto review Google. Rincian dan sumber resmi ada di [evaluasi sumber foto](PHOTO-SOURCE-OPTIONS.md).

Tidak ada live request foto, scraping Maps, login atau otomasi browser Google, penggunaan endpoint privat, atau bypass proteksi. Tidak ada API key yang diminta. Karena belum ada provider yang memenuhi scope dan hak penggunaan, registry tetap kosong sebagai fail-closed; ini bukan provider mock dan bukan klaim bahwa koleksi foto berhasil.

## Bagian implementasi yang berjalan

- Resolver Maps memvalidasi host dan membaca komponen lokasi yang tertanam di URL secara lokal. Ia tidak membuka short link, melakukan request/DNS lookup, atau memastikan bahwa identitas cocok dengan listing live.
- Sesi anonim dan proyek sementara tetap terisolasi menurut sesi pemilik, dengan retensi maksimal tujuh hari dan cleanup.
- Gallery menampilkan empty state jujur; tidak ada foto contoh, upload manual, endpoint unduhan palsu, atau tombol unduh yang belum berizin.
- Kontrak `PhotoCollectionProviderInterface` dan `PhotoProviderRegistry` menjadi titik integrasi, tetapi belum ada provider aktif.
- Provider/config/route Places lama telah dihapus. `.env` lokal tidak diubah. Database `maps` tidak dipakai.

## Tes terbaru

- `php tests/run.php`: **PASS, 37 assertions**.
- `php bin/migrate.php --check`: **PASS, 8 definisi idempoten**, tanpa `ALTER`/`DROP`.
- `php tests/integration_mysql.php` dengan guard yang memastikan `APP_ENV=test`, `SELECT DATABASE() = placefolio_test`: **PASS, 14 assertions** untuk parsing, isolasi proyek, expiry, registry kosong, rate limit, storage report, dan cleanup.
- `bash tests/http_smoke.sh` dengan guard `placefolio_test`: **PASS** untuk CSRF, parsing URL, empty gallery, route foto/upload lama 404, isolasi sesi, serta cleanup.
- `php -l` untuk PHP di `app/`, `public/`, `bin/`, dan `tests/`: **PASS**, tanpa syntax error.
- Sesudah tes, `projects`, `anonymous_sessions`, `temporary_workspaces`, dan `api_usage` di `placefolio_test` semuanya **0 baris**. Tidak ada query atau migrasi terhadap database `maps`.
- Pemeriksaan Chromium empat viewport (390×844, 768×1024, 1280×800, 1440×960) sebelumnya lulus pada baseline `d794154`. Pada sesi ini tidak ada perubahan kode frontend.

Tes di atas adalah unit/integrasi/HTTP pada data uji lokal. Itu **bukan** live test pencarian foto Google. Jumlah foto review yang diambil dan dimuat live saat ini **0 karena pengambilan belum dicoba**; jumlah foto gagal dimuat juga **tidak diukur**. Download individual belum tersedia dan belum dapat diuji. Parsing URL lokal lulus, tetapi validasi listing live belum dilakukan.

## Blocker dan pekerjaan belum selesai

Fitur `PHOTO SOURCE → PHOTO COLLECTION → REAL PHOTO RESULTS → GALLERY → DOWNLOAD` masih belum dikerjakan karena belum ditemukan sumber yang sekaligus cocok dengan URL publik sembarang, relasi foto-review, cara akses yang diizinkan, serta hak tampilan/simpan/download. Tidak ada kredensial, persetujuan proyek, kontrak provider, atau lisensi per foto yang dapat menutup celah itu. Mengimplementasikan scraper atau menampilkan foto venue sebagai pengganti akan melanggar persyaratan produk dan membuat klaim palsu.

Pekerjaan dapat dilanjutkan jika pemilik aplikasi memperoleh izin tertulis yang mencakup penggunaan foto review oleh aplikasi dan pengguna akhir, beserta metode akses yang patuh. Untuk GBP API, selain izin proyek dan OAuth, cakupan perlu dibatasi pada lokasi yang operator kelola dan hak foto kontributor harus dibuktikan. Untuk penyedia komersial, kontrak harus menyebut secara spesifik hak menampilkan, menyimpan, dan mengunduh gambar Google review serta metode perolehan datanya. Sampai itu tersedia, provider foto dan download tetap nonaktif.

## Legacy instalasi

Migrasi hanya menjalankan `CREATE TABLE IF NOT EXISTS`. Tabel/folder manual foto dari instalasi lama dibiarkan. Cleanup dapat menahan proyek/session legacy yang terkait baris foto lama agar FK cascade tidak menghapus konten tanpa keputusan operator. Backup sebelum pembersihan manual.
