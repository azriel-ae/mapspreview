# Evaluasi sumber foto Placefolio

## Kesimpulan

Target Placefolio tetap Google Maps URL → identifikasi lokasi → foto yang melekat pada ulasan Google → galeri → unduh satu per satu. Dari sumber resmi yang diperiksa, belum ada metode yang sekaligus mendukung URL ke lokasi publik sembarang dan memberi hak yang jelas untuk menyalin serta mengunduh foto review. Karena itu aplikasi tidak membuat request foto, tidak menampilkan gambar contoh, dan tidak menyediakan download. Registry provider kosong sampai sumber yang sesuai mendapat otorisasi dan lisensi.

## Google Business Profile API

Google Business Profile API adalah temuan paling dekat secara teknis dan bukan Google Maps Platform Places API. Resource review memuat `reviewMediaItems[]`, yang secara eksplisit mengidentifikasi media pada sebuah review. Field foto yang didokumentasikan adalah `thumbnailUrl` berupa URL FIFE. [1] [2]

Namun API tidak terbuka untuk lookup publik sembarang. Pemilik aplikasi perlu mendaftarkan dan memperoleh persetujuan proyek. Panduan mensyaratkan profil bisnis terverifikasi dan aktif selama lebih dari 60 hari serta website bisnis. Semua request memerlukan OAuth; bahkan proyek yang disetujui hanya dapat membaca listing yang dapat diakses akun terautentikasi. [3] [4] [5]

Kebijakan GBP membatasi penyimpanan konten API. Pengecualian terbatas untuk performa harus disimpan aman, sementara maksimal 30 hari, dan tidak dimanipulasi atau diagregasi. Google APIs Terms menyatakan konten pihak ketiga dapat dilindungi hak kekayaan intelektual; tanpa izin pemilik atau dasar hukum, Terms melarang pembuatan salinan permanen serta penyalinan dan distribusi. Dokumen yang diperiksa tidak menunjukkan bahwa pengelola listing otomatis memiliki hak unduh atas foto yang diunggah reviewer. Karena itu thumbnail tidak diperlakukan sebagai izin download. [6] [7] [8]

Dengan persetujuan dan akun operator, API ini mungkin cocok untuk menampilkan media review dari listing yang dikelola operator setelah scope produk dan kebijakan diperiksa. Namun ia bukan provider publik untuk setiap cafe dari sebuah Maps URL, dan hak unduh per foto tetap harus dibuktikan. Tidak ada kredensial atau persetujuan API yang dipakai, dan tidak ada live request selama pekerjaan ini.

## Alternatif lain yang diperiksa

Yelp Fusion menyediakan data bisnis, foto, dan ulasan melalui API. Dokumen yang diperiksa tidak menunjukkan bahwa foto bisnis terikat pada review tertentu, apalagi ulasan Google. Lisensi tampilan juga memiliki syarat atribusi dan retensi; hak unduh tidak terbukti. [9] [10] [11]

Tripadvisor Content API adalah program partner dan menawarkan foto/ulasan tingkat lokasi. Dokumen yang diperiksa tidak menunjukkan foto Google atau attachment foto per review dengan hak download umum. Halaman dokumentasi endpoint foto yang dicoba mengembalikan `AccessDenied`; pembatasan itu tidak dilewati. [12] [13]

Foursquare Photos mempunyai endpoint foto yang terkait dengan venue, bukan bukti bahwa foto terikat ke review Google. Dokumentasi menempatkan Photos di bagian API personalisasi yang ditandai deprecated, dan lisensi Places API tidak memberi hak mengambil konten Google. [14] [15] [16]

Google Places API (New) dapat mengembalikan foto terkait tempat, tetapi brief aktif melarang Google Maps API dan respons itu tidak menjamin bahwa foto dilampirkan pada review. Integrasi, route, dan konfigurasi Places yang dulu ada telah dihapus. [17]

Ketentuan Google Maps Platform melarang scraping/ekstraksi konten di luar layanan dan salinan/rehosting yang tidak diizinkan. Browser automation, sesi Google, URL tersembunyi, atau Gemini tidak dipakai sebagai jalan lain. [18]

## Resolver dan bagian yang tetap berjalan

Resolver menerima URL HTTPS lewat allowlist dan membaca komponen yang tertanam pada string URL, seperti label, koordinat, dan Place ID. Ia tidak membuka short link, melakukan DNS lookup, atau memverifikasi bahwa komponen cocok dengan listing live. Resolver tidak dapat membaca foto hanya dari URL.

Aplikasi mempertahankan sesi anonim, proyek sementara maksimal tujuh hari, halaman galeri yang menyatakan sumber belum tersedia, dan cleanup. Kontrak `PhotoCollectionProviderInterface` menyediakan titik integrasi masa depan. Provider yang didaftarkan wajib membatasi diri pada lokasi yang memang diizinkan dan mengembalikan status hak tampilan serta unduh per foto. Saat ini registry tidak memiliki provider terdaftar.

## References

[1]: https://developers.google.com/my-business/reference/rest/v4/accounts.locations.reviews "Google Business Profile Review resource"
[2]: https://developers.google.com/my-business/content/review-data "Google Business Profile review data guide"
[3]: https://developers.google.com/my-business/content/prereqs "Google Business Profile API prerequisites"
[4]: https://developers.google.com/my-business/content/faq "Google Business Profile API FAQ"
[5]: https://developers.google.com/my-business/content/implement-oauth "Google Business Profile OAuth guide"
[6]: https://developers.google.com/my-business/content/policies "Google Business Profile API policies"
[7]: https://developers.google.com/my-business/content/terms "Google Business Profile API terms index"
[8]: https://developers.google.com/terms "Google APIs Terms of Service"
[9]: https://docs.developer.yelp.com/docs/getting-started "Yelp Fusion Getting Started"
[10]: https://terms.yelp.com/developers/api_terms/20250113_en_us/ "Yelp API Terms"
[11]: https://terms.yelp.com/developers/display_requirements/ "Yelp Display Requirements"
[12]: https://developer-tripadvisor.com/ "Tripadvisor developer portal"
[13]: https://developer-tripadvisor.com/partner/json-api/documentation/location-photos/index.html "Tripadvisor location photos endpoint"
[14]: https://docs.foursquare.com/developer/reference/get-photo-details "Foursquare photo details endpoint"
[15]: https://docs.foursquare.com/developer/reference/photos "Foursquare Photos API overview"
[16]: https://foursquare.com/legal/terms/apilicenseagreement/ "Foursquare API License Agreement"
[17]: https://developers.google.com/maps/documentation/places/web-service/place-photos "Google Places API Place Photos"
[18]: https://cloud.google.com/maps-platform/terms "Google Maps Platform Terms of Service"
