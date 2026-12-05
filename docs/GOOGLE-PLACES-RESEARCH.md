# Integrasi foto Google Places

Placefolio memiliki provider Google Places API (New) untuk menampilkan foto terkait lokasi. Provider berada di server dan hanya berjalan ketika pemilik mengaktifkan `GOOGLE_PLACES_ENABLED`, menyetujui `GOOGLE_PLACES_OWNER_APPROVED`, menyiapkan API key server-side, menetapkan request limit positif, dan tautan memberi Place ID. Pengguna akhir tidak memasukkan key atau login Google.

Pemanggilan hanya terjadi setelah klik pengguna. Provider meminta field foto dan `googleMapsUri`, bukan `reviews`. Hasil ditandai `display-only`, disertai atribusi yang disediakan API serta tautan sumber Google Maps. Bytes foto dan nama resource tidak disimpan aplikasi; Placefolio tidak menyediakan tombol simpan, download, atau ZIP. Foto dimuat browser dari URL Google CDN, sehingga cache di luar kendali server aplikasi mungkin berlaku.

Places API mengembalikan foto terkait lokasi, tetapi tidak menjamin hasil khusus foto yang dilampirkan pada review pelanggan atau semua foto pada preview Maps. Aplikasi tidak mengambil teks review, komentar, atau profil reviewer.

Batas request Placefolio adalah penghitung jumlah panggilan, bukan plafon mata uang. Sebelum aktivasi, operator harus mengatur billing, API quota, key restrictions, budget alert, dan memahami harga layanan. Nilai default repository tetap nonaktif dan request limit nol.

Provider telah diuji dengan transport mock untuk memastikan disable gate membuat nol outbound requests, request cap diperiksa sebelum transport, atribusi tampil, output display-only, dan hasil tidak disimpan. **Tidak ada request API Google live dan tidak ada foto Google live yang diperoleh selama sesi kerja ini.**

## Referensi resmi

- [Place Photos API (New)](https://developers.google.com/maps/documentation/places/web-service/place-photos)
- [Google Maps Platform Places API Policies](https://developers.google.com/maps/documentation/places/web-service/policies)
- [Place Photos pricing and usage](https://developers.google.com/maps/documentation/places/web-service/usage-and-billing)
- [Set up Places API (New)](https://developers.google.com/maps/documentation/places/web-service/get-api-key)
