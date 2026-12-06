# Audit kelayakan foto Maps — catatan historis

> Audit ini berasal dari iterasi sebelum perubahan terbaru. Gunakan [evaluasi sumber foto terkini](PHOTO-SOURCE-OPTIONS.md), [arsitektur](ARCHITECTURE.md), dan [progres pengujian](PROGRESS.md) untuk status implementasi aktif.

Parser URL Maps dapat membaca label, Place ID, atau koordinat yang tertanam pada URL. Parser tidak mengidentifikasi ulang listing lewat Google, tidak memperluas short link, dan tidak memberi akses ke foto.

Repository sebelumnya menyiapkan dan menguji provider Places API (New) dengan transport mock. Provider lama tersebut sudah dihapus karena brief terkini melarang Google Maps API dan Places tidak menjamin foto yang dilampirkan pada review. Tidak ada request Google live atau foto Google live yang diperoleh. Tidak ada upload manual dalam aplikasi aktif; data legacy tidak dihapus otomatis.

Riset terbaru menemukan Google Business Profile Review API mengembalikan `reviewMediaItems`, tetapi akses dibatasi ke lokasi yang dapat diakses akun OAuth dan proyek yang disetujui. Terms yang diperiksa tidak memberi hak umum untuk mengunduh foto reviewer. Yelp, Tripadvisor, dan Foursquare juga tidak memenuhi kebutuhan foto review Google beserta izin unduh. Maka registry default kosong dan aplikasi tidak mengambil foto.

## Referensi resmi

- [Google Business Profile Review resource](https://developers.google.com/my-business/reference/rest/v4/accounts.locations.reviews)
- [Google Business Profile API policies](https://developers.google.com/my-business/content/policies)
- [Google APIs Terms](https://developers.google.com/terms)
- [Google Maps Platform Terms](https://cloud.google.com/maps-platform/terms)
- [Place Photos API (New)](https://developers.google.com/maps/documentation/places/web-service/place-photos)
- [Google Maps Platform Places API Policies](https://developers.google.com/maps/documentation/places/web-service/policies)
- [Gemini image understanding](https://ai.google.dev/gemini-api/docs/image-understanding)
