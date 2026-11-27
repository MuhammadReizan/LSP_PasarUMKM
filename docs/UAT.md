# User Acceptance Test (UAT): Pasar UMKM

Dokumen skenario uji penerimaan pengguna. Jalankan `php artisan migrate:fresh --seed` sebelum pengujian. Kata sandi semua akun demo: `password`.

| Kolom | Arti |
|---|---|
| **Hasil** | ✅ Sesuai / ❌ Tidak sesuai (isi saat pengujian bersama pengguna) |

## A. Pembeli

| ID | Skenario | Langkah | Hasil yang diharapkan | Hasil |
|---|---|---|---|---|
| P-01 | Pendaftaran akun | Buka `/daftar`, isi data valid, centang S&K, klik **Daftar Sekarang** | Diarahkan ke halaman status akun "Menunggu Verifikasi"; banner kuning muncul di atas | |
| P-02 | Validasi pendaftaran | Daftar dengan HP `12345` dan kata sandi `abc` | Pesan error berbahasa Indonesia di bawah field; data lain tetap terisi | |
| P-03 | Cek status (tamu) | Buka `/cek-status-pendaftaran`, isi `dewi@umkm.test` + `081270000004` | Kartu status "Menunggu Verifikasi" | |
| P-04 | Akun pending dikunci | Login `dewi@umkm.test`, buka `/keranjang` | Diarahkan ke status akun dengan peringatan | |
| P-05 | Ajukan ulang setelah ditolak | Login `andi@umkm.test`, perbaiki data, klik **Ajukan Ulang** | Status kembali "Menunggu Verifikasi"; admin menerima notifikasi | |
| P-06 | Login gagal | Login dengan kata sandi salah 6× | Pesan "Email atau kata sandi salah", lalu pembatasan percobaan | |
| P-07 | Cari & filter produk | Di `/produk`, cari "kopi", pilih kategori Minuman, urutkan Termurah | Hasil sesuai filter; jumlah produk tampil | |
| P-08 | Video produk | Buka detail "Kopi Robusta Semendo", klik **Video Produk** | Video YouTube terputar di area media | |
| P-09 | Tambah ke keranjang | Login `pembeli@umkm.test`, klik ikon keranjang di kartu produk | Toast sukses; badge keranjang bertambah tanpa reload | |
| P-10 | Checkout | Buka keranjang → **Lanjut ke Checkout** → **Buat Pesanan** | Pesanan baru berstatus "Menunggu Verifikasi"; stok produk berkurang | |
| P-11 | Batalkan pesanan | Pada pesanan "Menunggu Verifikasi", klik **Batalkan Pesanan** → konfirmasi | Status "Dibatalkan"; stok kembali | |
| P-12 | Konfirmasi pembayaran | Buka pesanan "Menunggu Pembayaran", unggah bukti (JPG), kirim | Status "Verifikasi Pembayaran"; bukti tampil di riwayat | |
| P-13 | Validasi file bukti | Unggah file > 2 MB atau `.exe` | Ditolak dengan pesan error | |
| P-14 | Status real-time | Biarkan detail pesanan terbuka, lalu admin menerima pesanan | Dalam ±20 detik muncul dialog "Status pesanan diperbarui" | |
| P-15 | Invoice | Buka pesanan "Selesai", klik **Invoice** | Invoice LUNAS siap cetak | |
| P-16 | Pengumuman | Buka `/pengumuman`, filter "Promo", buka detail | Daftar & detail tampil beserta gambar/video | |

## B. Admin (`admin@umkm.test`)

| ID | Skenario | Langkah | Hasil yang diharapkan | Hasil |
|---|---|---|---|---|
| A-01 | Dashboard | Login admin | Kartu tugas verifikasi, grafik omzet, status pesanan, stok menipis | |
| A-02 | Terima pendaftaran | Menu **Pendaftaran Akun** → **Terima** | Status "Diterima"; pembeli dapat notifikasi | |
| A-03 | Tolak pendaftaran | **Tolak** → isi alasan (min. 5 karakter) | Status "Ditolak" dengan alasan | |
| A-04 | Terima massal | Centang beberapa pendaftar → **Terima terpilih** | Semua terpilih diterima | |
| A-05 | Terima pesanan | Menu **Pesanan** → detail pesanan pending → **Terima Pesanan** | Status "Menunggu Pembayaran"; batas bayar 24 jam | |
| A-06 | Tolak pesanan | **Tolak Pesanan** → alasan | Status "Ditolak"; stok kembali | |
| A-07 | Verifikasi pembayaran | Menu **Pembayaran** → klik gambar bukti (zoom) → **Terima** | Pesanan "Diproses"; jumlah terjual bertambah | |
| A-08 | Tolak pembayaran | **Tolak** → alasan | Pesanan kembali "Menunggu Pembayaran"; pembeli bisa unggah ulang | |
| A-09 | Kirim & selesai | Pesanan "Diproses" → isi resi → **Tandai Dikirim** → **Tandai Selesai** | Status berurutan Dikirim → Selesai | |
| A-10 | CRUD Produk | Tambah produk + foto + link YouTube, edit harga, nonaktifkan, hapus | Perubahan tampil di katalog | |
| A-11 | CRUD Kategori | Tambah, ubah, hapus kategori kosong; coba hapus kategori berisi produk | Kategori berisi produk tidak bisa dihapus (alert) | |
| A-12 | CRUD Pengumuman | Buat pengumuman + gambar + video, sematkan; ubah jadi draf; hapus | Draf tidak tampil di halaman publik | |
| A-13 | Alert notification | Menu **Monitoring & Alert** → **Simulasi Error** | Halaman error ramah; alert tercatat & muncul merah di dashboard | |
| A-14 | Monitoring resource | Biarkan halaman monitoring terbuka | Nilai DB/disk/memori diperbarui tiap 10 detik | |
| A-15 | Ekspor laporan | Pesanan → **Ekspor CSV** | File CSV terunduh & terbaca di Excel | |
| A-16 | Otorisasi | Login sebagai pembeli lalu buka `/admin` | Halaman 403 "Akses Ditolak" | |

## Tanda Tangan

| Peran | Nama | Tanggal | Paraf |
|---|---|---|---|
| Pengembang | Muhammad Reizan | | |
| Pengguna / Asesor | | | |
