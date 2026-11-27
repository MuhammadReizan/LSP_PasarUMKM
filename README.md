<div align="center">

# 🛍️ Pasar UMKM

**Aplikasi web penjualan produk UMKM**: pendaftaran pembeli terverifikasi, pemesanan, konfirmasi pembayaran, dan pengumuman, dibangun dengan Laravel 13, MySQL, dan Tailwind CSS.

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white)
![Alpine.js](https://img.shields.io/badge/Alpine.js-3-8BC0D0?logo=alpinedotjs&logoColor=white)
![Tests](https://img.shields.io/badge/tests-12%20passed-brightgreen)

</div>

> Proyek uji kompetensi **Skema Pengembang Web (Web Developer)**, studi kasus *Case 12: Penjualan Produk UMKM*.
> Disusun oleh **Muhammad Reizan**.

---

## Daftar Isi

1. [Ringkasan Fitur](#-ringkasan-fitur)
2. [Spesifikasi & Dependensi](#-spesifikasi--dependensi)
3. [Instalasi](#-instalasi)
4. [Akun Demo](#-akun-demo)
5. [Alur Bisnis](#-alur-bisnis)
6. [Struktur Database](#-struktur-database)
7. [Arsitektur & Struktur Folder](#-arsitektur--struktur-folder)
8. [Pemetaan Ruang Lingkup Soal](#-pemetaan-ruang-lingkup-soal)
9. [Pengujian](#-pengujian)
10. [Perintah Penting](#-perintah-penting)

---

## ✨ Ringkasan Fitur

### Pembeli
| Use case | Implementasi |
|---|---|
| Melakukan pendaftaran akun | Form `/daftar` dengan validasi (format HP Indonesia, kekuatan kata sandi, persetujuan S&K). Akun baru berstatus **Menunggu Verifikasi**. |
| Melihat status pendaftaran akun | `/akun/status` (setelah login) dengan timeline verifikasi & auto-refresh, serta `/cek-status-pendaftaran` untuk tamu (cek dengan email + nomor HP). Akun yang ditolak dapat **memperbaiki data & mengajukan ulang**. |
| Login ke aplikasi | `/masuk` dengan *rate limiting* 5×/menit dan *remember me*. |
| Melakukan pemesanan produk | Katalog dengan pencarian, filter kategori/harga, dan pengurutan → keranjang (AJAX) → checkout. Stok **direservasi** saat checkout (transaksi + `lockForUpdate`). |
| Melihat status pemesanan | `/pesanan` dengan tab status, plus halaman detail dengan **timeline progres** yang memperbarui diri otomatis saat admin mengubah status. |
| Melakukan konfirmasi pembayaran | Unggah bukti transfer (gambar/PDF, pratinjau sebelum unggah), *countdown* batas bayar, salin nomor rekening, dan unggah ulang jika bukti ditolak. |
| Melihat pengumuman | `/pengumuman` dengan filter jenis (Info/Promo/Penting), gambar sampul, dan video YouTube. |

### Admin
| Use case | Implementasi |
|---|---|
| Login ke aplikasi | Diarahkan ke `/admin` (dashboard). |
| Memverifikasi pendaftaran akun | Terima/tolak dengan **alasan wajib**, terima massal (*bulk*), pencarian & filter status. |
| Memverifikasi pemesanan produk | Terima (pembeli diberi batas bayar 24 jam) / tolak (stok dikembalikan otomatis). Dilanjutkan **kirim (no. resi) → selesai**. |
| Memverifikasi pembayaran | Kartu bukti transfer dengan zoom, peringatan jika nominal tidak sama dengan tagihan, terima/tolak dengan alasan. |
| Mengelola pengumuman | CRUD lengkap: gambar, video YouTube, sematkan, draf, dan jadwal terbit. |

### Fitur tambahan (peningkatan)
- **Dashboard analitik**: omzet 14 hari (Chart.js), komposisi status pesanan, produk terlaris, stok menipis, dan antrean tugas verifikasi.
- **CRUD Produk & Kategori**: foto, video (YouTube atau unggah MP4/WEBM), produk unggulan, aktif/nonaktif, dan *soft delete*.
- **Notifikasi in-app real-time** (*polling*): setiap perubahan status mengirim notifikasi ke pembeli/admin, lengkap dengan toast dan badge counter di sidebar admin.
- **Alert Notification & Monitoring**: setiap exception otomatis dicatat ke tabel `system_alerts` dan muncul di dashboard. Health check (DB, disk, memori, storage, cache, queue, stok) memperbarui diri tiap 10 detik. Tersedia tombol **Simulasi Error** untuk demo.
- **Pembatalan otomatis** pesanan yang melewati batas bayar, lewat scheduler.
- **Invoice** siap cetak/PDF dan **ekspor laporan pesanan ke CSV** (Excel).
- Halaman error ramah (403/404/419/429/500/503), toast flash message, dialog konfirmasi, deteksi offline.
- Desain responsif (mobile → desktop), aksesibel (fokus keyboard, `aria-*`, skip link).

---

## 🧰 Spesifikasi & Dependensi

| Komponen | Versi | Keterangan |
|---|---|---|
| PHP | ≥ 8.3 | Ekstensi: `pdo_mysql`, `gd`, `fileinfo`, `mbstring`, `intl` |
| Laravel | 13.x | Framework PHP (MVC) |
| MySQL | 8.x | Database utama (10 tabel) |
| Node.js | ≥ 20 | Build aset frontend |
| Composer | 2.x | Manajer paket PHP |

**Library frontend** (`package.json`)

| Library | Fungsi |
|---|---|
| [Tailwind CSS 4](https://tailwindcss.com) + `@tailwindcss/forms` | Framework CSS utility-first |
| [Alpine.js 3](https://alpinejs.dev) + `@alpinejs/collapse` | Interaktivitas ringan (dropdown, modal, pratinjau file, polling) |
| [SweetAlert2](https://sweetalert2.github.io) | Toast, dialog konfirmasi, prompt alasan penolakan, alert error |
| [Chart.js 4](https://www.chartjs.org) | Grafik dashboard admin (dimuat *lazy*) |
| Vite 8 + `laravel-vite-plugin` | Bundler aset & font (Plus Jakarta Sans via Bunny Fonts) |

**Multimedia**: foto produk & pengumuman (upload / URL), video produk (YouTube embed atau file MP4/WEBM), video profil UMKM di beranda, bukti transfer (gambar/PDF).

---

## 🚀 Instalasi

```bash
# 1. Clone repositori
git clone https://github.com/<username>/pasar-umkm.git
cd pasar-umkm

# 2. Install dependensi
composer install
npm install

# 3. Konfigurasi environment
cp .env.example .env
php artisan key:generate
```

Atur koneksi database di `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pasar_umkm
DB_USERNAME=root
DB_PASSWORD=
```

```bash
# 4. Buat database, tabel, dan data contoh
mysql -u root -e "CREATE DATABASE pasar_umkm"
php artisan migrate --seed

# 5. Hubungkan folder upload ke public
php artisan storage:link

# 6. Build aset & jalankan
npm run build
php artisan serve
```

Buka **http://localhost:8000**. Untuk pengembangan dengan *hot reload*, jalankan `npm run dev` di terminal terpisah.

> **Scheduler (opsional):** jalankan `php artisan schedule:work` agar pembatalan pesanan kedaluwarsa dan health check berjalan otomatis.

---

## 🔑 Akun Demo

Kata sandi semua akun: **`password`**. Di mode lokal, halaman login juga menyediakan tombol isi-otomatis.

| Peran | Email | Status |
|---|---|---|
| Admin | `admin@umkm.test` | — |
| Pembeli | `pembeli@umkm.test` | Diterima (memiliki pesanan di berbagai status) |
| Pembeli | `siti@umkm.test`, `budi@umkm.test` | Diterima |
| Pembeli | `dewi@umkm.test`, `rizky@umkm.test` | Menunggu verifikasi |
| Pembeli | `andi@umkm.test` | Ditolak |

---

## 🔄 Alur Bisnis

### Status pendaftaran akun
```mermaid
stateDiagram-v2
    [*] --> Pending: Pembeli mendaftar
    Pending --> Approved: Admin menerima
    Pending --> Rejected: Admin menolak (alasan)
    Rejected --> Pending: Pembeli memperbaiki data & ajukan ulang
    Approved --> [*]: Dapat bertransaksi
```

### Status pesanan & pembayaran
```mermaid
stateDiagram-v2
    [*] --> MenungguVerifikasi: Checkout (stok direservasi)
    MenungguVerifikasi --> Ditolak: Admin tolak (stok kembali)
    MenungguVerifikasi --> Dibatalkan: Pembeli batal (stok kembali)
    MenungguVerifikasi --> MenungguPembayaran: Admin terima (batas 24 jam)
    MenungguPembayaran --> VerifikasiPembayaran: Pembeli unggah bukti
    MenungguPembayaran --> Dibatalkan: Lewat batas waktu (scheduler)
    VerifikasiPembayaran --> MenungguPembayaran: Admin tolak bukti
    VerifikasiPembayaran --> Diproses: Admin terima pembayaran
    Diproses --> Dikirim: Admin input resi
    Dikirim --> Selesai: Admin tandai selesai
```

---

## 🗄️ Struktur Database

10 tabel. Inti bisnis ada di 7 tabel: `users`, `categories`, `products`, `orders`, `order_items`, `payments`, `announcements`. Tabel pendukung: `system_alerts` dan `notifications`, ditambah tabel bawaan Laravel (`sessions`, `cache`, `jobs`).

```mermaid
erDiagram
    users ||--o{ orders : membuat
    users ||--o{ payments : mengunggah
    users ||--o{ announcements : menulis
    users ||--o{ notifications : menerima
    categories ||--o{ products : mengelompokkan
    products ||--o{ order_items : dipesan
    orders ||--|{ order_items : berisi
    orders ||--o{ payments : dibayar

    users { bigint id PK
        string name
        string email UK
        string phone
        text address
        string role "admin|buyer"
        string status "pending|approved|rejected"
        text rejection_reason
        bigint verified_by FK }
    products { bigint id PK
        bigint category_id FK
        string name
        string slug UK
        string umkm_name
        int price
        int stock
        string image
        string video_url
        string video_path
        bool is_active }
    orders { bigint id PK
        string code UK
        bigint user_id FK
        string status
        int subtotal
        int shipping_cost
        int total
        text shipping_address
        timestamp payment_due_at }
    order_items { bigint id PK
        bigint order_id FK
        bigint product_id FK
        string product_name "snapshot"
        int price "snapshot"
        int quantity }
    payments { bigint id PK
        bigint order_id FK
        string bank_name
        int amount
        string proof_path
        string status }
    announcements { bigint id PK
        string title
        longtext content
        string image
        string video_url
        string type
        bool is_pinned
        bool is_published }
```

**Keputusan desain penting**
- `order_items` menyimpan **snapshot** nama & harga produk, sehingga riwayat transaksi tidak berubah walaupun produk diedit atau dihapus.
- Produk memakai **soft delete**, jadi relasi ke pesanan lama tetap aman.
- Harga disimpan sebagai `unsigned int` rupiah (tanpa desimal) untuk menghindari error pembulatan.
- Status menggunakan **PHP Enum** (`app/Enums`) lengkap dengan label & warna, sehingga satu sumber kebenaran dipakai di backend dan tampilan.

---

## 🏗️ Arsitektur & Struktur Folder

```
app/
├── Enums/                 # OrderStatus, PaymentStatus, AccountStatus, UserRole
├── Exceptions/            # BusinessException → ditampilkan sebagai alert ke pengguna
├── Http/
│   ├── Controllers/
│   │   ├── Admin/         # Dashboard, Registration, Order, Payment, Product, Category, Announcement, System
│   │   ├── Auth/          # Login, Register, RegistrationStatus
│   │   └── Buyer/         # Cart, Checkout, Order
│   ├── Middleware/        # EnsureRole (role:admin), EnsureAccountApproved (approved)
│   └── Requests/          # Form Request validasi (Register, Checkout, Payment, Product, Announcement)
├── Models/                # Eloquent + relasi, scope, accessor
├── Notifications/         # StatusNotification (database channel)
├── Policies/              # OrderPolicy: pembeli hanya boleh akses pesanannya sendiri
├── Services/              # Logika bisnis terpusat
│   ├── CartService.php           # keranjang berbasis session
│   ├── OrderService.php          # checkout, verifikasi, pembayaran (DB transaction + row lock)
│   ├── NotificationService.php
│   └── SystemHealthService.php   # monitoring resource
└── Support/helpers.php    # rupiah(), media_url(), youtube_embed()
resources/views/
├── components/            # layout (app/admin/auth), badge, field, product-card, icon, dll.
├── admin/ …               # halaman admin
├── errors/                # halaman error ramah
└── …                      # halaman publik & pembeli
config/umkm.php            # ongkir, rekening bank, batas bayar, ambang monitoring
```

**Keamanan**: CSRF di semua form, *password hashing* bcrypt, *rate limit* login/registrasi/checkout, otorisasi berlapis (middleware peran → middleware status akun → Policy kepemilikan), validasi tipe & ukuran file upload, *mass assignment protection* (`#[Fillable]`), dan *escaping* output Blade.

---

## ✅ Pemetaan Ruang Lingkup Soal

| No | Ruang lingkup | Implementasi |
|---|---|---|
| 1 | Laravel sebagai framework PHP | Laravel 13 (MVC, Eloquent, Blade, Form Request, Policy, Notification, Scheduler) |
| 2 | MySQL, minimal 3 tabel | 10 tabel dengan foreign key, index, dan constraint (lihat ERD) |
| 3 | Framework CSS | Tailwind CSS 4 dengan tema kustom (`resources/css/app.css`) |
| 4 | Library eksternal | Alpine.js, SweetAlert2, Chart.js, @tailwindcss/forms |
| 5 | Otentikasi & otorisasi | Login/registrasi manual, middleware `role` & `approved`, `OrderPolicy` |
| 6 | Operasi CRUD | Produk, Kategori, Pengumuman (penuh), Pesanan, Pembayaran, Profil |
| 7 | Alert saat aplikasi bermasalah | Toast flash, validasi inline, halaman error kustom, `system_alerts` + dashboard, alert offline & error JS, health check |
| 8 | Unsur multimedia | Foto produk/pengumuman, video YouTube & MP4, video profil di beranda, bukti transfer |
| 9 | GitHub sebagai VCS | Repositori Git dengan riwayat commit |
| 10 | README.md | Dokumen ini |

---

## 🧪 Pengujian

```bash
php artisan test
```

Suite `tests/Feature/UmkmFlowTest.php` (12 test, 100+ assertion) menguji seluruh use case secara end-to-end: registrasi → verifikasi, otorisasi peran & kepemilikan, alur pesan-bayar-kirim-selesai, pengembalian stok saat ditolak/dibatalkan, stok tidak cukup, pembatalan otomatis, CRUD produk & pengumuman, alert error, dan *smoke test* semua halaman. Skenario UAT manual tersedia di [`docs/UAT.md`](docs/UAT.md).

---

## 🛠️ Perintah Penting

| Perintah | Fungsi |
|---|---|
| `php artisan migrate:fresh --seed` | Reset database + data contoh |
| `php artisan umkm:health-check` | Cek kesehatan resource & catat alert bila bermasalah |
| `php artisan umkm:cancel-expired` | Batalkan pesanan yang melewati batas bayar |
| `php artisan schedule:work` | Jalankan scheduler (dua perintah di atas otomatis) |
| `php artisan test` | Jalankan pengujian otomatis |
| `npm run dev` / `npm run build` | Kompilasi aset frontend |

---

<div align="center">Dibuat untuk Uji Kompetensi LSP · Pengembang Web · 2026</div>
