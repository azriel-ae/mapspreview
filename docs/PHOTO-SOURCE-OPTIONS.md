# Sumber foto Placefolio

Placefolio dimulai dari tautan Google Maps. Resolver lokal dapat membaca label, koordinat, atau Place ID apabila komponennya memang tersedia di URL. Parsing tidak melakukan HTTP/DNS lookup. Short link tidak dibuka otomatis. Tanpa sumber API, aplikasi tidak memperoleh foto; pengguna dapat membuka listing asli melalui link eksternal.

Provider resmi Google Places API (New) disiapkan untuk menampilkan foto yang terkait lokasi. Provider nonaktif secara default dan hanya dapat digunakan setelah pemilik mengatur API key server-side, persetujuan, request limit positif, billing/quota Google Cloud, key restriction, serta kontrol biaya. Pengguna akhir tidak login atau memasukkan key.

Hasil Places diminta on-demand ketika URL memuat Place ID. Aplikasi meminta foto dan URI Maps, bukan review text. Foto yang diterima ditampilkan bersama atribusi dan tautan sumber, tetapi tidak disimpan oleh aplikasi dan tidak tersedia lewat tombol unduh/ZIP. Places API tidak menjamin hasilnya khusus foto yang dilampirkan pada ulasan pelanggan.

Placefolio tidak menjalankan otomasi browser atas preview Maps, mengekstrak URL tersembunyi, menyalin/mengunduh gambar, menggunakan sesi akun Google, melewati proteksi, atau memakai Gemini untuk membuka konten yang dibatasi. Tidak ada galeri berisi dummy photos.

## Data instalasi lama

Seluruh alur manual upload sudah dihapus dari aplikasi baru. Migrasi tidak mengubah atau menghapus tabel/file legacy; `manual_photos`, BLOB, dan `storage/manual-photos/` lama dibiarkan di tempat. Cleanup menahan proyek/session lama yang terhubung ke baris legacy agar cascade FK tidak menghapus foto otomatis. Operator boleh menghapusnya hanya setelah backup dan keputusan eksplisit.

Lihat [riset Google Places](GOOGLE-PLACES-RESEARCH.md), [catatan keputusan](DECISIONS.md), dan [progres terbaru](PROGRESS.md).
