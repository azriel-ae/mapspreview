# Catatan keputusan teknis

## 1. Placefolio tetap berpusat pada Google Maps URL

**Keputusan:** Alur utama tetap menerima tautan Maps, memvalidasi dan membaca informasi yang sudah tertanam pada URL, lalu membuat proyek sementara anonim. Aplikasi bukan upload tool, file manager, cloud storage, editor foto, atau social network.

**Alasan:** Tujuan produk adalah meninjau foto pelanggan yang dilampirkan pada ulasan Google. Namun URL publik tidak memberi hak atau akses ke foto, dan tidak ada provider yang memenuhi seluruh kebutuhan saat ini.

## 2. URL tidak di-fetch atau dikembangkan

**Keputusan:** Resolver menerima HTTPS host/path yang di-allowlist dan mengurai URL lokal. Short link hanya dikenali, tidak diikuti.

**Alasan:** Parsing dapat membaca koordinat, Place ID, atau label jika tersedia. Itu tidak memverifikasi listing dan tidak memberi akses ke gambar. Tanpa HTTP/DNS lookup, resolver tidak menjadi SSRF proxy.

## 3. Proyek anonim dan sementara

**Keputusan:** Tidak ada akun end-user. Proyek diikat ke hash token sesi PHP, expiry dibatasi maksimal tujuh hari, dan cleanup harus dijadwalkan host setiap hari.

**Alasan:** Retensi membatasi data proyek. Waktu kedaluwarsa tidak otomatis menghapus data apabila cleanup tidak berjalan.

## 4. Tidak ada integrasi Google Maps API aktif

**Keputusan:** Kode, route, dan konfigurasi Google Places API (New) dihapus. Aplikasi tidak melakukan request Google untuk mengumpulkan foto dan tidak melakukan scraping, browser automation, atau pembacaan sesi akun.

**Alasan:** Brief aktif melarang Google Maps API. Selain itu, Places API memberi foto terkait lokasi tetapi bukan jaminan media yang terikat pada review tertentu. Kode/config lama tidak boleh dibiarkan sebagai jalur yang dapat diaktifkan diam-diam.

## 5. Registry provider kosong dan unduhan ditutup

**Keputusan:** Ditambahkan kontrak provider generik yang memerlukan hak display serta hak download eksplisit per item. Registry default kosong. Galeri menampilkan status unavailable; tidak ada tombol upload atau download.

**Alasan:** Google Business Profile API memang mempunyai `reviewMediaItems`, tetapi akses dibatasi ke lokasi yang dapat diakses akun ber-OAuth dan proyek yang disetujui. Syarat yang diperiksa tidak memberi hak umum untuk menyalin atau mengunduh foto pelanggan. Yelp, Tripadvisor, dan Foursquare juga tidak membuktikan akses ke foto review Google beserta izin download. Detail ada di [evaluasi sumber foto](PHOTO-SOURCE-OPTIONS.md).

## 6. Upload manual dihapus; legacy tidak dihapus otomatis

**Keputusan:** Alur manual upload sudah tidak ada di route/controller/repository/service/UI/schema instalasi baru. Migration hanya membuat tabel yang belum ada. Tidak ada `DROP`, perubahan tabel legacy, atau penghapusan folder lama.

**Alasan:** Foto lama dari instalasi terdahulu perlu keputusan retensi terpisah. Cleanup menahan proyek/sesi yang terkait baris `manual_photos` lama agar cascade FK tidak menghapusnya otomatis. Operator perlu backup sebelum memutuskan penghapusan manual.

## 7. Monitoring dan cleanup

**Keputusan:** `php bin/storage-report.php` hanya melaporkan kapasitas dan status proyek/legacy. `php bin/cleanup.php` menghapus proyek expired baru dan log lama.

**Alasan:** Storage monitoring tetap penting bagi proyek sementara. Operator bertanggung jawab menjadwalkan cleanup harian.

## Referensi resmi

- [Google Business Profile Review resource](https://developers.google.com/my-business/reference/rest/v4/accounts.locations.reviews)
- [Google Business Profile API policies](https://developers.google.com/my-business/content/policies)
- [Google Business Profile API prerequisites](https://developers.google.com/my-business/content/prereqs)
- [Google Business Profile API FAQ](https://developers.google.com/my-business/content/faq)
- [Google APIs Terms](https://developers.google.com/terms)
- [Google Maps Platform Terms](https://cloud.google.com/maps-platform/terms)
