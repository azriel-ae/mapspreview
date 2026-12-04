# Audit Placefolio: foto dari tautan Google Maps

**Tanggal audit:** 4 Desember 2026  
**Cakupan:** pemeriksaan kode yang ada, tes lokal, dan dokumentasi resmi untuk menilai sumber foto yang diizinkan. Tidak ada kode aplikasi yang diubah dalam audit ini. Tidak ada permintaan Places API langsung yang dikirim.

## Kondisi implementasi sekarang

Placefolio saat ini mengelola tautan Google Maps dan menyediakan galeri sementara untuk foto yang diunggah manual. Alur `/resolve` memvalidasi tautan, membaca sebagian komponennya, lalu membuat proyek di sesi anonim jika MySQL tersedia. Galeri menunjukkan informasi yang berhasil dibaca dari URL dan tautan **Buka Google Maps**. Foto Maps tidak diminta atau ditampilkan di galeri.

Tidak ada pemanggilan Google Places, Wikimedia, atau Gemini untuk mengambil foto dalam kode aktif. Provider foto lama sudah dihapus. Tampilan galeri hanya memuat file unggahan manual melalui `/photos/view`, dengan pemeriksaan sesi pemilik. Skema masih memuat tabel media/provider lama seperti `media_assets` dan `provider_monthly_usage`, tetapi saat ini tidak ada provider aktif yang memakai tabel itu. Keberadaannya bukan bukti bahwa foto Maps sudah diambil.

## Kemampuan parsing link tanpa API

`LocationResolver` memeriksa URL secara lokal tanpa permintaan HTTP atau DNS. Ia menerima HTTPS pada daftar host terbatas, lalu mencoba membaca label dari path/query, Place ID jika tertanam di query atau fragment, dan koordinat dari pola URL tertentu. Ini hanya informasi yang tertulis dalam URL; sistem tidak memverifikasi tempat terhadap Google. Tautan pendek `maps.app.goo.gl` dikenali tetapi tidak diikuti otomatis. Host atau format Maps lain di luar allowlist saat ini bisa ditolak.

Karena format link tidak selalu memuat Place ID atau detail yang sama, parser bisa menyimpan tautan tanpa mampu memastikan identitas tempat. Jika Place ID tidak ada, integrasi resmi kelak harus meminta pengguna mengonfirmasi hasil pencarian sebelum meminta foto agar kafe bernama mirip tidak tertukar.

## Kemampuan akses foto yang tersedia

**Tanpa API:** tidak ada jalur di aplikasi saat ini untuk membaca foto dari preview Maps hanya dari URL. Tombol eksternal membuka halaman Maps supaya pengguna dapat melihat foto di sana. Parsing link saja tidak memberikan referensi foto atau file gambar.

**Melalui Places API resmi:** secara teknis API dapat memberi Place Photo references lewat Place Details, Nearby Search, atau Text Search; Places Photo kemudian mengembalikan gambar. Referensi foto harus diambil dari respons API yang baru, tidak boleh di-cache, dan bisa kedaluwarsa. Dokumentasi menyebut hingga 10 foto per lokasi dalam respons tersebut dan menganjurkan pemuatan on-demand.[1]

Namun, ini adalah foto yang terkait dengan suatu tempat, bukan jaminan feed yang identik dengan semua foto yang terlihat di Google Maps atau kumpulan foto yang secara khusus terikat pada ulasan pelanggan. Dokumentasi menyebut foto dapat berasal dari pemilik bisnis maupun pengguna, tetapi tidak menjanjikan bahwa hasil API sama dengan seluruh foto preview atau menyediakan izin unduh per foto.[1] Jadi kriteria “hanya foto yang diunggah pelanggan ke ulasan” belum dapat dipastikan hanya dari API foto ini.

Foto dari API dapat ditampilkan dalam aplikasi dengan ketentuan atribusi. Google mewajibkan kredit untuk penulis foto, dan setiap foto harus memberi pengguna akses langsung ke sumbernya di Maps melalui `googleMapsUri`. Untuk thumbnail galeri, atribusi dapat diringkas hanya jika versi lebih besar yang memuat atribusi lengkap bisa dibuka. Foto API juga harus diberi branding Google Maps sesuai panduan.[2] Atribusi ini adalah atribusi penulis foto, bukan pengambilan teks ulasan. Aplikasi dapat menghindari meminta field `reviews`, tetapi tetap harus menampilkan atribusi foto yang diwajibkan.

## Batasan penyimpanan dan unduhan

Ketentuan Places API melarang prefetch, penyimpanan, ekstraksi, atau redistribusi konten di luar pengecualian yang ditentukan. Place ID adalah pengecualian caching yang disebutkan; nama resource foto bukan. Dokumentasi yang ditinjau mendukung rancangan **tampilan langsung saat diminta**, bukan pengarsipan file foto Google atau unduhan oleh pengguna. Tidak ada tombol unduh untuk foto Google yang dapat dinyalakan berdasarkan status izin API saja. Jika ada lisensi terpisah dari pemegang hak yang secara jelas mencakup penyimpanan dan distribusi, ruang lingkup lisensi itu perlu diperiksa terlebih dahulu; akses melalui Maps atau keberadaan foto publik sendiri bukan bukti izin tersebut.[1][2][3]

Fitur manual yang ada terpisah dari foto Google. JPG, PNG, dan WebP diperiksa dari isi file; batasnya 8 MiB dan 24 megapiksel per foto, 30 foto dan 100 MiB per galeri. File disimpan di `storage/manual-photos/` di luar web root. Lihat, unduh, dan hapus memerlukan sesi anonim pemilik. Proyek mengikuti `SESSION_TTL_DAYS` (default 7 hari, batas 1–30 hari) dan cleanup menghapus proyek kedaluwarsa. Fitur ini tidak otomatis memenuhi tujuan melihat foto Maps, tetapi audit tidak menghapusnya.

## Kebutuhan integrasi yang sah

Pengguna akhir tidak harus memasukkan API key atau login Google. Pengelola aplikasi dapat mengonfigurasi credential di sisi server. Namun, Places API meminta API key atau OAuth dan proyek Google Cloud dengan billing aktif; penggunaan tunduk pada harga, quota, dan SKU yang berlaku. Karena itu integrasi tidak bisa dijanjikan selalu gratis. Key perlu dibatasi sesuai layanan dan lingkungan yang digunakan.[4][5]

Jika integrasi dipilih, aplikasi sebaiknya hanya meminta field foto yang diperlukan, setelah pengguna menekan tombol untuk memuat foto. Gunakan Place ID dari link jika valid; jika tidak ada, minta konfirmasi kandidat hasil Text Search sebelum melanjutkan. Jangan minta teks ulasan atau profil reviewer. Atribusi penulis foto yang diwajibkan tetap harus ditampilkan. Hasil foto tidak disimpan di MySQL atau disk, dan setiap permintaan perlu dibatasi untuk mengendalikan biaya.[1][2]

Gemini bukan sumber foto Maps. Dokumentasinya menjelaskan gambar sebagai input yang dikirim ke model, misalnya data gambar, file, atau URL yang dapat diakses. Gemini dapat dipertimbangkan untuk menganalisis gambar yang sudah diberikan secara sah, tetapi tidak membuka akses ke foto Maps atau mengubah batasan izin.[6]

## Rekomendasi arsitektur

Pisahkan engine sumber foto dari gallery service dan nyatakan izin sebagai kemampuan yang berbeda: `display`, `store`, dan `download`. Untuk Places API, nilai default yang didukung bukti saat ini adalah **tampil: ya dengan syarat; simpan: tidak; unduh: tidak**. Hasilnya harus bersifat transient dan hanya dimuat atas tindakan pengguna. Simpan Place ID bila diperlukan, tetapi jangan menyimpan nama resource foto atau byte gambar API. UI wajib menampilkan atribusi penulis, branding Google Maps, dan tautan sumber. Jangan klaim bahwa foto tersebut pasti merupakan semua foto pelanggan dari ulasan.

Untuk aset yang boleh disimpan/diunduh, gunakan sumber terpisah dengan lisensi atau izin eksplisit yang terdokumentasi. Metadata seperti source, source reference, attribution, permission status, download eligibility, retrieval status, dan waktu pengambilan cocok disimpan hanya jika syarat sumber tersebut mengizinkan penyimpanan metadata. Jangan mencampurkan status hak foto unggahan, foto API Google, dan foto berlisensi pihak ketiga.

## Bukti pengujian aktual

- `php tests/run.php` lulus dengan **26 assertion**, termasuk validasi host/skema, parsing label/Place ID/koordinat, dan short link yang tidak diikuti otomatis. Tes tidak menghubungi Google.
- `php bin/migrate.php --check` lulus dan memvalidasi **16 definisi tabel idempotent**.
- Tes MySQL pada database disposable `placefolio_test` lulus dengan **14 assertion** untuk isolasi sesi, metadata foto manual, pembatasan laju, kedaluwarsa, dan penghapusan file. Setelah tes, jumlah proyek, sesi, dan foto pada database uji kembali nol.
- Smoke test HTTP lokal sebelumnya berhasil membuat galeri, mengunggah fixture PNG uji, mengembalikan foto untuk sesi pemilik, menolak sesi anonim lain, lalu menghapus foto dan menolak akses setelah penghapusan. Ini membuktikan route unggah manual, bukan akses Google.
- **Belum diuji:** panggilan Places API live. Tidak ada panggilan eksternal yang dikirim, jadi laporan ini tidak mengklaim API key, billing, kuota, atau respons foto Google telah diuji. Tes unit dan integrasi lokal tidak membuktikan akses API live.

## Daftar perubahan jika pemilik memilih API resmi

1. Tambahkan provider Places API server-side yang modular, dengan key milik operator, field mask minimal, batas jumlah foto, timeout, rate limit, dan kontrol kuota bulanan. Nonaktifkan secara default sampai key, billing, dan batas penggunaan dikonfigurasi.
2. Tambahkan aksi pengguna untuk memuat foto. Jika link tidak mengandung Place ID, minta konfirmasi lokasi hasil pencarian terlebih dahulu.
3. Tambahkan tampilan transient untuk foto API, atribusi wajib, branding Google Maps, dan tautan `googleMapsUri`. Jangan menampilkan tombol simpan/unduh untuk foto API tanpa izin terpisah yang jelas.
4. Jangan meminta field teks ulasan atau data profil reviewer. Tampilkan hanya atribusi penulis foto yang diwajibkan bagi foto yang ditampilkan.
5. Perbarui terms, privacy, UI, serta petunjuk konfigurasi untuk mengungkapkan API, billing, atribusi, dan batas retensi. Tambahkan tes untuk field attribution, kegagalan API, dan memastikan foto API tidak dipersistenkan.
6. Pertahankan upload manual sampai pemilik memutuskan sebaliknya. Jangan mengklaim acceptance penuh untuk “foto review pelanggan + download” karena sumber API yang ditinjau tidak menjamin foto review saja dan tidak memberi izin unduh standar.

**Kesimpulan:** foto tempat bisa ditampilkan di Placefolio melalui Places API resmi dengan biaya potensial dan kewajiban atribusi, tetapi sumber ini tidak menjamin foto khusus dari ulasan pelanggan dan tidak mendukung arsip/unduhan bebas. Tanpa API, Placefolio dapat memvalidasi link dan membuka Maps, tetapi tidak mengambil foto. Integrasi live belum diuji dan belum diaktifkan.

## Referensi

[1]: https://developers.google.com/maps/documentation/places/web-service/place-photos "Place Photos New"
[2]: https://developers.google.com/maps/documentation/places/web-service/policies "Policies and Attributions for Places API"
[3]: https://cloud.google.com/maps-platform/terms/maps-service-terms "Google Maps Platform Service Specific Terms"
[4]: https://developers.google.com/maps/documentation/places/web-service/usage-and-billing "Places API Usage and Billing"
[5]: https://developers.google.com/maps/documentation/places/web-service/get-api-key "Set up Places API New"
[6]: https://ai.google.dev/gemini-api/docs/image-understanding "Gemini Image Understanding"
