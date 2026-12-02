# Alternatif foto lokasi tanpa biaya API

## Rekomendasi untuk Placefolio

Pilihan paling masuk akal untuk menghindari biaya Google adalah menjadikan **Wikimedia Commons API** sebagai sumber foto opsional, bukan menyalin foto dari Google Maps. Satu permintaan `generator=geosearch` dengan namespace file, koordinat, dan radius dapat mengembalikan koordinat file serta `imageinfo` sekaligus. Metadata itu menyediakan URL thumbnail, halaman sumber, pembuat, nama lisensi, dan URL lisensi. Uji langsung untuk titik di San Francisco menghasilkan berkas tergeotag dalam radius 1 km; jaraknya dapat dihitung dari koordinat file dan koordinat pencarian. [2] [10] [11] [12]

Ini tidak akan menemukan semua lokasi. Hasil bergantung pada apakah kontributor telah mengunggah dan memberi koordinat pada gambar. Foto Commons juga bukan foto ulasan Google dan tidak dijamin menunjukkan bagian dalam/luar POI yang sama. Antarmuka harus menyebut sumber “Wikimedia Commons”, menunjukkan jarak, dan memberi pengguna tautan halaman file untuk memeriksa konteks.

Setiap file harus ditangani sesuai lisensinya. Commons mensyaratkan informasi lisensi dan sumber, serta nama pembuat; penggunaan ulang dapat mengharuskan atribusi, tautan ke lisensi, dan ketentuan share-alike. Status copyright yang tercantum juga tetap perlu diperiksa. Jangan mengaktifkan unduhan untuk file yang metadata lisensinya tidak lengkap atau tidak mengizinkan penggunaan tersebut. [4] [5]

## Pilihan cadangan

**Openverse** menyediakan API terbuka tanpa biaya untuk pengguna anonim maupun terdaftar, tetapi permintaannya dibatasi. Ketentuan Openverse melarang scraping katalog dan menyatakan bahwa Openverse tidak menjamin validitas lisensi setiap media; Placefolio harus memeriksa halaman sumber dan persyaratan lisensi per foto. Ketentuannya juga menyisakan kemungkinan biaya untuk penggunaan komersial atau berat, sehingga saya tidak akan menjanjikannya sebagai layanan gratis tanpa batas. Pencarian nama kota/tempat dapat membantu, tetapi hasil teks bukan bukti foto benar-benar di lokasi itu. [6] [7]

**Unggah foto milik pengguna** memberi hasil paling tepat dan tidak memerlukan API foto eksternal. Ini memerlukan penyimpanan dan moderasi di server Placefolio, serta konfirmasi bahwa pengunggah berhak membagikan foto. Biaya hosting/storage tetap bergantung pada infrastruktur, meski tidak ada tagihan provider foto.

**Mapillary** dapat dipertimbangkan untuk citra street-level, bukan sebagai pengganti foto ulasan tempat. API-nya memerlukan token aplikasi/pengguna dan ketentuan developer serta atribusi tersendiri; karena itu, ia bukan pilihan paling sederhana untuk sasaran “tanpa akun dan tanpa biaya tak terduga”. [8] [9]

## Mengapa bukan scraping Google Maps

Kebijakan Places API melarang mengekstrak atau men-scrape konten Google Maps untuk dipakai di luar layanan, termasuk melakukan prefetch, indexing, penyimpanan, atau redistribusi konten yang dibatasi. Karena itu, mengotomasi preview Maps, mengambil URL gambar tersembunyi, atau memakai proxy untuk menghindari batasan bukan alternatif yang aman. Jalur Google yang sesuai tetap API resmi, yang memerlukan konfigurasi Cloud/API key dan billing; untuk benar-benar menghindari jalur itu, gunakan sumber gambar lain seperti Commons atau gambar yang diunggah pengguna. [1]

## Implementasi Placefolio

1. Provider Commons menggunakan koordinat yang diparsing lokal; jika tidak ada koordinat, tidak ada permintaan Commons. Pencarian dibatasi pada radius 1 km, paling banyak 12 kandidat per panggilan, dan paling banyak 8 kartu hasil.
2. Satu panggilan geosearch juga meminta koordinat dan `imageinfo`. Placefolio tidak menyimpan berkas; kartu menunjukkan pembuat, judul, jarak hasil perhitungan geotag, lisensi, serta halaman file Commons.
3. Hasil hanya ditampilkan bila URL HTTPS berada pada host yang diizinkan, pembuat dan judul tersedia, serta lisensi CC BY, CC BY-SA, CC0, atau public domain dikenali. Opsi unduh dibuka pada halaman file Commons, bukan diproksikan oleh Placefolio.
4. Google Places provider tetap nonaktif secara default. Unggah foto pengguna masih dapat menjadi fallback terpisah bila dibangun dengan penyimpanan, moderasi, dan bukti hak yang sesuai.

**Kesimpulan:** Commons memberi peluang mendapatkan foto lokasi tanpa key Google dan tanpa tagihan API foto, tetapi cakupannya lebih rendah dan sumber fotonya berbeda dari preview Google Maps. Jika syaratnya harus mengambil foto yang sama persis dari Google Maps dengan biaya Rp0, tidak ada jalur otomatis yang aman untuk saya implementasikan; scraping bertentangan dengan kebijakan Google dan juga dengan spesifikasi Placefolio. [1] [2] [4]

## Referensi

[1]: https://developers.google.com/maps/documentation/places/web-service/policies "Google Places API policies"
[2]: https://commons.wikimedia.org/w/api.php?action=help&modules=query%2Bgeosearch&format=json "Wikimedia Commons GeoSearch API help"
[3]: https://commons.wikimedia.org/wiki/Commons:API "Wikimedia Commons API"
[4]: https://commons.wikimedia.org/wiki/Commons:Reusing_content_outside_Wikimedia "Reuse Wikimedia Commons content outside Wikimedia"
[5]: https://commons.wikimedia.org/wiki/Commons:Licensing "Wikimedia Commons licensing policy"
[6]: https://api.openverse.org/ "Openverse API documentation"
[7]: https://docs.openverse.org/terms_of_service.html "Openverse Terms of Service"
[8]: https://www.mapillary.com/developer/api-documentation "Mapillary API documentation"
[9]: https://www.mapillary.com/terms "Mapillary Terms of Use"
[10]: https://commons.wikimedia.org/w/api.php?action=query&list=geosearch&gscoord=37.78918%7C-122.40335&gsradius=1000&gslimit=5&gsnamespace=6&format=json "Live Wikimedia Commons geosearch example"
[11]: https://commons.wikimedia.org/w/api.php?action=query&titles=File%3AWikimedia%20Foundation%20office%20in%20San%20Francisco%20-%20A%20table%20with%20periodicals%20beside%20the%20reception.jpg&prop=imageinfo&iiprop=url%7Cextmetadata&format=json "Live imageinfo license and attribution example"
[12]: https://commons.wikimedia.org/w/api.php?action=query&generator=geosearch&ggscoord=37.78918%7C-122.40335&ggsradius=1000&ggslimit=2&ggsnamespace=6&prop=coordinates%7Cimageinfo&coprop=type&iiprop=url%7Cextmetadata&iiurlwidth=800&format=json "Live combined geosearch and image metadata example"
