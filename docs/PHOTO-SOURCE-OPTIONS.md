# Evaluasi sumber foto ulasan Placefolio

**Diperiksa pada 6–7 Desember 2026.** Target tetap: URL Google Maps publik → lokasi → foto yang benar-benar dilampirkan pada review Google Maps → tampilkan di Placefolio → unduh setiap foto bila diizinkan. Foto umum lokasi, foto profil, dan foto promosi bukan hasil yang dapat diterima.

## Kesimpulan

Tidak ditemukan sumber yang memenuhi seluruh kebutuhan sekaligus: menerima lokasi publik sembarang, membuktikan hubungan foto dengan review Google Maps, dapat digunakan tanpa Google Maps Platform API dan tanpa scraping yang melanggar batasan, serta memberi hak yang jelas untuk menampilkan, menyimpan, dan mengunduh foto.

Sebagian layanan pihak ketiga secara teknis menaruh URL gambar di objek review. Dokumentasi itu tidak membuktikan hak atas gambar. Untuk kandidat yang menyatakan dirinya scraper, pengambilan data juga bertentangan dengan batas proyek agar tidak memakai scraping yang melanggar ketentuan. Google Business Profile API merupakan jalur resmi terdekat, tetapi dibatasi pada listing yang dikelola akun OAuth dan tidak membuktikan hak unduh foto pelanggan.

Karena itu tidak ada provider yang diaktifkan dan tidak ada permintaan foto live yang dikirim. Fitur utama **belum selesai**. Placefolio tidak mempunyai hasil foto nyata untuk ditampilkan atau diunduh.

## Kandidat yang diperiksa

### Google Business Profile API — review media resmi

Resource Review mendokumentasikan `reviewMediaItems[]` sebagai media yang terkait langsung dengan review dan menyediakan `thumbnailUrl`. Ini adalah bukti paling kuat bahwa API resmi dapat mengidentifikasi media review, tetapi API ini bukan lookup publik untuk sembarang Maps URL. Endpoint memerlukan akun/lokasi Business Profile yang terverifikasi dan dapat diakses oleh akun ber-OAuth. Pemohon juga membutuhkan persetujuan proyek; panduan prasyarat mensyaratkan pemohon mengelola profil yang aktif dan terverifikasi. [1] [2] [3] [4]

Business Profile API bukan Places API. Namun, kebijakan penyimpanan hanya memberi pengecualian terbatas untuk penggunaan performa di dalam proyek, aman dan sementara maksimal 30 hari. Ketentuan Google menyatakan konten pihak ketiga dapat dilindungi hak kekayaan intelektual. Dokumen yang diperiksa tidak memberi hak umum kepada pengelola listing untuk menyimpan salinan permanen atau menyediakan download atas foto yang diunggah reviewer. API tercatat tanpa biaya bagi pengguna terdaftar, tetapi tetap memerlukan persetujuan akses, OAuth, dan tunduk pada kuota. [5] [6] [7]

**Putusan:** tidak cocok untuk URL publik sembarang dan hak unduh belum terbukti. Integrasi terbatas untuk listing yang dikelola operator hanya dapat dipertimbangkan setelah akses, ruang lingkup, dan izin gambar disetujui secara tertulis.

### Google Places API — foto place, bukan foto review

Places API menyediakan foto pada tingkat lokasi. Skema foto berdiri terpisah dari objek review dan tidak membuktikan bahwa foto tertentu dilampirkan pada review tertentu. Place Photos membutuhkan nama resource foto dari Places API, API key, serta atribusi. Google Maps Platform membatasi scraping dan penggunaan ulang konten di luar layanan; izin untuk meng-host ulang atau menawarkan unduhan tidak terbukti. Penggunaan Places API juga dilarang oleh brief ini dan memiliki tarif berdasarkan SKU serta pemakaian. [8] [9] [10] [11] [12]

**Putusan:** tidak diimplementasikan. Foto lokasi umum tidak boleh menggantikan target foto review.

### Preview Google Maps publik dan scraping

Maps URLs membuka Google Maps; URL itu bukan antarmuka yang mengembalikan inventaris review atau foto kepada Placefolio. Ketentuan Google Maps Platform melarang ekstraksi atau scraping konten untuk digunakan di luar layanan. Tidak ditemukan izin umum untuk aplikasi pihak ketiga menyimpan atau mengunduh foto yang ditautkan ke review. [8] [9] [10]

**Putusan:** scraping preview, otomasi browser/sesi Google, endpoint privat, dan bypass proteksi tidak digunakan.

### Yelp Fusion / Yelp Places API

Yelp menyediakan data review, foto profil, dan foto bisnis di ekosistem Yelp. Endpoint Reviews mengembalikan kutipan review; field `image_url` yang dibahas FAQ merupakan foto profil, sedangkan foto bisnis tidak ditunjukkan sebagai lampiran review individual. Data Yelp bukan foto review Google dan tidak dapat dipetakan hanya dari URL Google Maps. [13] [14] [15]

Akses memerlukan kredensial API. Akses review/foto bergantung paket berbayar. Ketentuan display mewajibkan atribusi dan tautan Yelp, membatasi penyimpanan konten, serta tidak membuktikan hak untuk memberi pengguna download file foto. [15] [16] [17]

**Putusan:** tidak cocok untuk sumber maupun identitas foto yang diminta.

### Tripadvisor Content API / Terra

Content API lama telah dijadwalkan sunset pada 31 Agustus 2026. API penggantinya, Terra, memang mendokumentasikan array `photos` pada objek review Tripadvisor dengan keterangan foto yang diunggah bersama review. Itu foto review Tripadvisor, bukan review Google. Terra menggunakan lokasi Tripadvisor yang dicakup paket/allowlist dan bukan URL Google Maps arbitrer. [18] [19] [20]

Terra membatasi konten pada tampilan menurut kontrak/policy. Kebijakan caching melarang download, penyimpanan, penyalinan, atau re-host foto kecuali perjanjian tertulis memberi hak khusus. Harga dan batas API bergantung paket serta penggunaan. [20] [21] [22] [23]

**Putusan:** relasi foto-review tersedia untuk Tripadvisor, tetapi sumber, lokasi, dan hak download tidak cocok.

### Foursquare Places / Photos API

Endpoint Photos mengembalikan foto untuk FSQ Place/venue, bukan foto yang terkait dengan review Google Maps. Endpoint tips dapat menampilkan foto pada tip Foursquare milik pengguna yang terautentikasi; itu bukan media review Google dan bukan inventaris umum untuk suatu lokasi. API memerlukan identitas FSQ Place dan kredensial, bukan URL Maps sembarang. [24] [25]

Lisensi Places mengatur penggunaan dengan atribusi, tetapi dokumen yang ditinjau tidak membuktikan hak untuk menyimpan biner foto atau memberikannya sebagai unduhan pengguna. Biaya dan kuota bergantung pada produk/tier; tarif khusus endpoint foto yang diteliti tidak dapat dipastikan dari halaman publik yang tersedia. [26] [27]

**Putusan:** foto venue Foursquare tidak boleh disajikan sebagai foto review Google.

### SerpApi Google Maps Reviews

Dokumentasi SerpApi menaruh field `images` pada objek review sehingga gambar dapat dikenali secara struktural sebagai review-specific. Namun, SerpApi menggambarkan layanan Google Maps-nya sebagai scraping. Endpoint review meminta `data_id` atau `place_id`; dokumentasi tidak membuktikan dukungan untuk semua bentuk URL publik, seperti short link. Terms yang diperiksa tidak membuktikan lisensi foto pihak ketiga untuk ditampilkan ulang, disimpan, atau diunduh. [28] [29] [30]

Layanan memerlukan API berbayar setelah kuota gratis dan tarif/kuota bergantung paket. Harga tidak mengubah ketiadaan hak foto yang jelas atau konflik dengan batasan scraping Placefolio. [31]

**Putusan:** tidak diaktifkan.

### Outscraper Google Maps Reviews API

Outscraper mendokumentasikan `review_img_url` dan `review_img_urls` pada data review, berbeda dari endpoint Google Maps Photos yang berisi foto tingkat lokasi. Endpoint memerlukan API key Outscraper; dokumentasi produk menerima beberapa bentuk query/ID, tetapi penerimaan semua bentuk URL publik tidak terbukti. [32] [33]

Outscraper menyebut produknya sebagai scraper. Halaman harga yang diperiksa menyebut 500 review per periode 30 hari, lalu tarif berjenjang per seribu review; ketersediaan API pada tier gratis tidak terbukti. Terms melarang penggunaan ilegal atau pelanggaran hak pihak ketiga, tetapi tidak memberi lisensi eksplisit atas foto review Google untuk ditampilkan, disimpan, atau diunduh. [33] [34] [35]

**Putusan:** data teknis foto review ada, tetapi metode dan hak penggunaan tidak memenuhi persyaratan Placefolio.

### Apify Google Maps Reviews Scraper

Actor komunitas Apify menerima URL/ID lokasi dan menyatakan dapat mengeluarkan daftar gambar yang melekat pada review. Halaman Actor menyebut harga mulai US$0,30 per 1.000 review, di luar ketentuan penggunaan platform. [36]

Actor tersebut secara eksplisit adalah scraper. Ketentuan Actor mewajibkan penggunaan yang sah dan sesuai hukum serta menyerahkan tanggung jawab atas hak pihak ketiga kepada pengguna. Actor Output dapat diperlakukan sebagai Customer Data di platform, tetapi itu bukan lisensi atas foto pihak ketiga atau izin untuk mengunduh dan menayangkannya ulang. [37] [38]

**Putusan:** tidak diaktifkan karena scraping dan hak gambar belum terbukti.

### DataForSEO Google Reviews API

Pengumuman resmi DataForSEO mendokumentasikan `review_id` dan array `images` pada objek Google review; contoh menunjukkan URL gambar yang dikaitkan dengan review. API memakai metode task POST lalu GET. Dokumentasi mengatakan biaya mengikuti jumlah review (`depth`) dan prioritas; Sandbox tersedia untuk pengujian. [39] [40]

Ini bukan Google Maps Platform API, tetapi dokumen yang ditinjau tidak membuktikan izin pemilik foto untuk menampilkan, menyimpan, atau menawarkan download gambar. Terms DataForSEO membatasi penggunaan SERP data agar tidak bersaing atau merugikan penyedia mesin pencari dan mensyaratkan pengguna menanggung klaim terkait pelanggaran hak. Dokumentasi yang diperiksa juga tidak membuktikan bahwa URL Maps publik sembarang diterima langsung sebagai identitas, atau bahwa penggunaan pengambilan datanya memenuhi larangan scraping Placefolio. [40] [41]

**Putusan:** field foto review secara teknis ditemukan, tetapi hak, penerimaan input, dan kesesuaian metode belum terbukti; tidak digunakan.

## Kondisi kode dan bagian yang berjalan

`LocationResolver` hanya membaca komponen yang tertanam pada string URL Google Maps. Ia tidak membuka short link, melakukan request jaringan, atau membuktikan bahwa nama/koordinat cocok dengan listing live. Karena itu resolver bukan sumber foto atau verifikasi identitas listing.

Aplikasi mempertahankan sesi anonim, proyek sementara dengan retensi maksimal tujuh hari, isolasi pemilik proyek, halaman galeri dengan empty state jujur, cleanup, serta kontrak `PhotoCollectionProviderInterface`. `PhotoProviderRegistry` tetap kosong agar URL publik tidak memicu request foto tanpa sumber yang berizin. Tidak ada foto dummy, upload manual, Places API aktif, scraping, atau download palsu.

## Kriteria untuk membuka blokir

Implementasi baru hanya dapat dimulai jika ada sumber yang secara tertulis memenuhi semua poin berikut: identitas listing yang dapat dicocokkan; relasi foto-ke-review yang dibuktikan; jalur akses yang tidak melanggar batasan pengguna; sumber dan atribusi; serta hak untuk menampilkan, menyimpan, dan memberi download individual kepada pengguna akhir. Jika memakai Business Profile API, scope harus dibatasi pada listing yang dikelola operator dan tetap memerlukan izin yang mencakup foto kontributor. Jika memakai penyedia pihak ketiga, kontrak harus secara spesifik menjamin hak atas foto Google review dan menjelaskan metode perolehan data yang patuh. API key atau URL foto saja tidak memenuhi kriteria ini.

## Referensi

[1]: https://developers.google.com/my-business/reference/rest/v4/accounts.locations.reviews "Google Business Profile Review resource"
[2]: https://developers.google.com/my-business/reference/rest/v4/accounts.locations.reviews/list "Google Business Profile reviews list method"
[3]: https://developers.google.com/my-business/content/prereqs "Google Business Profile API prerequisites"
[4]: https://developers.google.com/my-business/content/oauth-overview "Google Business Profile OAuth overview"
[5]: https://developers.google.com/my-business/content/policies "Google Business Profile API policies"
[6]: https://developers.google.com/terms "Google APIs Terms of Service"
[7]: https://developers.google.com/my-business/content/pricing "Google Business Profile API pricing"
[8]: https://cloud.google.com/maps-platform/terms "Google Maps Platform Terms of Service"
[9]: https://developers.google.com/maps/documentation/urls/get-started "Google Maps URLs"
[10]: https://www.google.com/help/terms_maps/ "Google Maps End User Additional Terms of Service"
[11]: https://developers.google.com/maps/documentation/places/web-service/place-photos "Google Places API Place Photos"
[12]: https://developers.google.com/maps/documentation/places/web-service/policies "Google Places API policies and attributions"
[13]: https://docs.developer.yelp.com/reference/v3_business_reviews "Yelp Reviews endpoint"
[14]: https://docs.developer.yelp.com/reference/v3_business_info "Yelp Business Details endpoint"
[15]: https://docs.developer.yelp.com/docs/places-faq "Yelp Places API FAQ"
[16]: https://terms.yelp.com/developers/api_terms/20250113_en_us/ "Yelp API Terms of Use"
[17]: https://www.yelp.com/developers/display_requirements "Yelp Display Requirements"
[18]: https://docs.terra.tripadvisor.com/docs/faq.md "Tripadvisor Terra migration FAQ"
[19]: https://docs.terra.tripadvisor.com/reference/locationreviewsget.md "Tripadvisor Terra Location Reviews"
[20]: https://docs.terra.tripadvisor.com/docs/api-master-terms.md "Tripadvisor Terra API Master Terms"
[21]: https://docs.terra.tripadvisor.com/docs/caching-policy "Tripadvisor Terra Caching Policy"
[22]: https://docs.terra.tripadvisor.com/docs/usage-based-pricing.md "Tripadvisor Terra usage-based pricing"
[23]: https://docs.terra.tripadvisor.com/docs/api-access-and-limits.md "Tripadvisor Terra access and limits"
[24]: https://docs.foursquare.com/fsq-developers-places/reference/place-photos "Foursquare Get Place Photos"
[25]: https://docs.foursquare.com/developer/reference/get-user-tips "Foursquare Get User Tips"
[26]: https://foursquare.com/legal/terms/apilicenseagreement/ "Foursquare Places API License Agreement"
[27]: https://docs.foursquare.com/fsq-developers-places/reference/pricing "Foursquare Places API pricing"
[28]: https://serpapi.com/google-maps-reviews-api "SerpApi Google Maps Reviews API"
[29]: https://serpapi.com/google-maps-photos-api "SerpApi Google Maps Photos API"
[30]: https://serpapi.com/legal "SerpApi legal documents"
[31]: https://serpapi.com/pricing "SerpApi pricing"
[32]: https://docs.outscraper.com/endpoints/google-maps-reviews/ "Outscraper Google Maps Reviews API reference"
[33]: https://outscraper.com/google-maps-reviews-api/ "Outscraper Google Maps Reviews API"
[34]: https://outscraper.com/pricing/ "Outscraper pricing"
[35]: https://outscraper.com/terms-of-service/ "Outscraper Terms of Service"
[36]: https://apify.com/compass/google-maps-reviews-scraper "Apify Google Maps Reviews Scraper Actor"
[37]: https://docs.apify.com/legal/actor-terms-and-conditions "Apify Actor Terms and Conditions"
[38]: https://docs.apify.com/legal/general-terms-and-conditions "Apify General Terms and Conditions"
[39]: https://dataforseo.com/update/photos-review-ids-google-reviews-api "DataForSEO Google Reviews API photo fields announcement"
[40]: https://docs.dataforseo.com/v3/reviews/google/overview/ "DataForSEO Google Reviews API overview"
[41]: https://dataforseo.com/terms-of-service "DataForSEO Terms of Service"
