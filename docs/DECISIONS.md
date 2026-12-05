# Catatan keputusan teknis

## 1. Placefolio berpusat pada Google Maps URL

**Keputusan:** Tindakan utama adalah menempelkan tautan Maps. Aplikasi memvalidasi dan membaca informasi yang tertanam pada URL; ia tidak berubah menjadi upload tool, file manager, cloud storage, editor foto, atau social network.

**Alasan:** Tujuan produk terbaru adalah pencarian lokasi dan koleksi foto melalui sumber foto yang diizinkan. Fitur manual upload tidak lagi sesuai.

## 2. URL tidak di-fetch atau dikembangkan

**Keputusan:** Resolver hanya menerima HTTPS host/path yang di-allowlist dan mengurai URL lokal. Short link hanya dikenali; tidak diikuti.

**Alasan:** Parsing tanpa API dapat membaca koordinat, Place ID, atau label jika tersedia dalam tautan, tetapi tidak membuktikan identitas listing dan tidak memberi akses ke gambar. Tanpa HTTP/DNS lookup, resolver tidak dapat menjadi SSRF proxy.

## 3. Proyek anonim dan sementara

**Keputusan:** Tidak ada akun. Proyek ditautkan ke hash token session PHP, expiry dibatasi maksimal tujuh hari, dan cleanup harus dijadwalkan host setiap hari.

**Alasan:** Sesi anonim menjaga alur ringkas, sementara expiry dan job cleanup membatasi data yang disimpan. Pencatatan expiry tidak dengan sendirinya menghapus data bila job tidak berjalan.

## 4. Places API opsional, disabled default

**Keputusan:** Provider API (New) memerlukan `GOOGLE_PLACES_ENABLED`, persetujuan owner, API key server-side, request limit positif, Place ID valid, CSRF, rate limit, dan aksi muat dari pengguna. Provider meminta foto dan URI Maps, bukan `reviews`.

**Alasan:** Tidak ada API key live atau persetujuan biaya/kebijakan yang diberikan. Request limit hanya menghitung panggilan, bukan memberi pagu biaya. Billing, Cloud quota, pembatasan key, dan budget alert harus dikonfigurasi terpisah.

## 5. Foto Places bersifat transient dan display-only

**Keputusan:** Hasil hanya ditampilkan lewat URL media/atribusi yang disediakan provider. Aplikasi tidak menyimpan bytes atau nama resource foto dan tidak menawarkan tombol simpan/unduh atau ZIP.

**Alasan:** API tidak menjamin foto khusus review pelanggan, dan akses tampilan bukan izin arsip/redistribusi. UI harus menyertakan atribusi dan link sumber sesuai ketentuan yang berlaku. Perilaku cache browser/CDN pihak ketiga di luar kendali aplikasi harus diungkapkan.

## 6. Manual upload dihapus; legacy tidak dihapus otomatis

**Keputusan:** Route, controller, repository, service, validation, UI/JS, schema baru, konfigurasi, dan tes upload manual dihapus. Migration baru hanya membuat tabel yang belum ada. Tidak ada `DROP`, pengubahan tabel legacy, atau penghapusan folder lama.

**Alasan:** Pemilik mengubah arah produk secara eksplisit, tetapi data upload dari instalasi lama perlu keputusan retensi terpisah. Cleanup mengecualikan proyek/sesi yang terhubung baris `manual_photos` lama agar cascade FK tidak menghapus foto otomatis. Operator wajib backup sebelum menghapus tabel/file legacy secara manual.

## 7. Monitoring dan cleanup

**Keputusan:** `php bin/storage-report.php` hanya melaporkan ukuran estimated database, jumlah proyek/sesi, request provider, serta keberadaan data/file legacy. `php bin/cleanup.php` menghapus proyek expired baru dan log lama.

**Alasan:** Storage monitoring tetap penting bagi proyek sementara. Repository tidak memilih atau mem-provision host, jadi operator bertanggung jawab pada cron/scheduler dan pemantauan hasil.

## Sumber kebijakan provider

[1] [Place Photos API (New)](https://developers.google.com/maps/documentation/places/web-service/place-photos) menjelaskan permintaan foto dan atribusi.
[2] [Google Maps Platform Places API Policies](https://developers.google.com/maps/documentation/places/web-service/policies) menjelaskan penggunaan konten dan kebijakan penyimpanan.
