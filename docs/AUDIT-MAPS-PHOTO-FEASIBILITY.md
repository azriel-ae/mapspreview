# Snapshot historis kelayakan foto dari Google Maps

> Dokumen ini adalah catatan historis keadaan sebelum product flow dirework pada 5 Desember 2026. Rekomendasi lama untuk mempertahankan upload manual telah digantikan. Gunakan [arsitektur terkini](ARCHITECTURE.md), [keputusan terbaru](DECISIONS.md), dan [progres pengujian](PROGRESS.md) sebagai status aplikasi sekarang.

## Temuan teknis dan batas sumber yang tetap relevan

- Parsing URL Maps dapat dilakukan lokal untuk label, Place ID, atau koordinat yang tertanam. Parsing tidak mengidentifikasi ulang listing terhadap Google dan tidak memberi akses ke foto.
- Short link dapat dikenali, tetapi tidak diekspansi tanpa mekanisme yang disetujui. Aplikasi tidak fetch URL pengguna.
- Tanpa integrasi foto resmi, Placefolio tidak dapat memperoleh foto dari preview Maps hanya dari tautan.
- Places API dapat mengembalikan foto terkait tempat apabila operator menyiapkan API, key, billing, quota, request cap, dan persetujuan. Hasil tidak dijamin semua foto Maps atau foto yang hanya dilampirkan pada review.
- Tempat API membutuhkan atribusi dan tautan sumber sesuai dokumentasi. Implementasi saat ini meminta field foto/Google Maps URI, bukan review text.
- Foto API tidak disimpan atau diunduh melalui Placefolio. Akses tampilan tidak membuktikan izin pengarsipan, redistribusi, atau unduh.
- Gemini bukan sumber foto Maps dan tidak memberi jalan untuk membuka konten yang dibatasi.

Provider Places API baru telah disiapkan dengan transport mock. **Tidak ada request API Google live yang dilakukan dan tidak ada foto Google live yang berhasil dimuat pada pengembangan ini.** Keputusan produk terbaru menghapus seluruh flow manual upload dari aplikasi aktif, namun data/foto legacy dari instalasi terdahulu tidak dihapus otomatis.

## Referensi dokumentasi resmi

[1] [Place Photos API (New)](https://developers.google.com/maps/documentation/places/web-service/place-photos)
[2] [Google Maps Platform Places API Policies](https://developers.google.com/maps/documentation/places/web-service/policies)
[3] [Google Maps Platform Service Specific Terms](https://cloud.google.com/maps-platform/terms/maps-service-terms)
[4] [Places API Usage and Billing](https://developers.google.com/maps/documentation/places/web-service/usage-and-billing)
[5] [Set up Places API (New)](https://developers.google.com/maps/documentation/places/web-service/get-api-key)
[6] [Gemini image understanding](https://ai.google.dev/gemini-api/docs/image-understanding)
