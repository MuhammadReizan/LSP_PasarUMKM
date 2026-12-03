<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\StatusNotification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    private const IMG = 'https://images.unsplash.com/photo-%s?w=900&h=900&fit=crop&q=80';

    public function run(): void
    {
        /* ---------------- Pengguna ---------------- */
        $admin = User::create([
            'name' => 'Admin Pasar UMKM',
            'email' => 'admin@umkm.test',
            'phone' => '081200001234',
            'address' => 'Jl. Rajawali No. 14, Palembang',
            'password' => 'password',
            'role' => UserRole::Admin,
            'status' => AccountStatus::Approved,
            'verified_at' => now(),
        ]);

        $buyers = collect([
            ['Muhammad Reizan', 'pembeli@umkm.test', AccountStatus::Approved, null],
            ['Siti Aisyah', 'siti@umkm.test', AccountStatus::Approved, null],
            ['Budi Santoso', 'budi@umkm.test', AccountStatus::Approved, null],
            ['Dewi Lestari', 'dewi@umkm.test', AccountStatus::Pending, null],
            ['Rizky Pratama', 'rizky@umkm.test', AccountStatus::Pending, null],
            ['Andi Wijaya', 'andi@umkm.test', AccountStatus::Rejected, 'Alamat tidak lengkap dan nomor HP tidak dapat dihubungi.'],
        ])->map(fn ($b, $i) => User::create([
            'name' => $b[0],
            'email' => $b[1],
            'phone' => '08127'.str_pad((string) ($i + 1), 7, '0', STR_PAD_LEFT),
            'address' => fake('id_ID')->streetAddress().', Palembang, Sumatera Selatan',
            'password' => 'password',
            'role' => UserRole::Buyer,
            'status' => $b[2],
            'rejection_reason' => $b[3],
            'verified_at' => $b[2] === AccountStatus::Pending ? null : now()->subDays(10 - $i),
            'verified_by' => $b[2] === AccountStatus::Pending ? null : $admin->id,
            'created_at' => now()->subDays(12 - $i),
        ]));

        /* ---------------- Kategori ---------------- */
        $cat = collect([
            ['Makanan & Camilan', '🍪', 'Camilan khas daerah, kue kering, dan makanan beku.'],
            ['Minuman', '☕', 'Kopi, teh herbal, madu, dan minuman tradisional.'],
            ['Kerajinan Tangan', '🧺', 'Anyaman, kerajinan kayu, dan gerabah buatan tangan.'],
            ['Fashion & Aksesoris', '👜', 'Tas, perhiasan, dan aksesoris karya pengrajin lokal.'],
            ['Kecantikan & Perawatan', '🧼', 'Sabun alami dan produk perawatan tubuh herbal.'],
        ])->mapWithKeys(fn ($c) => [$c[0] => Category::create(['name' => $c[0], 'icon' => $c[1], 'description' => $c[2]])]);

        /* ---------------- Produk ---------------- */
        $products = collect([
            ['Makanan & Camilan', 'Pempek Kapal Selam Frozen (isi 10)', 'Pempek Cek Lia', 'Palembang', 85000, 40, 1000, 'pak', '1563245372-f21724e3856d', true, 64, null,
                'Pempek kapal selam asli Palembang dengan isian telur bebek utuh, dibuat dari ikan tenggiri segar tanpa pengawet. Dikemas vakum dan dibekukan sehingga tahan hingga 3 bulan di freezer. Sudah termasuk cuko kental pedas manis.'],
            ['Makanan & Camilan', 'Keripik Singkong Balado', 'Dapur Mak Ijah', 'Lahat', 18000, 120, 250, 'bungkus', '1599490659213-e2b9527bd087', true, 210, 'https://www.youtube.com/watch?v=PZWJgH2TglM',
                'Keripik singkong renyah dengan bumbu balado racikan sendiri: pedas, manis, dan gurih. Diproduksi harian dalam jumlah kecil sehingga selalu segar. Berat bersih 250 gram.'],
            ['Makanan & Camilan', 'Kemplang Panggang Khas Palembang', 'Kemplang Bu Sari', 'Palembang', 25000, 80, 300, 'bungkus', '1566478989037-eec170784d0b', false, 132, 'https://www.youtube.com/watch?v=ood6Be3-62A',
                'Kerupuk kemplang ikan gabus yang dipanggang di atas bara, bukan digoreng, sehingga lebih sehat dan rendah minyak. Cocok sebagai teman makan atau oleh-oleh.'],
            ['Makanan & Camilan', 'Kue Kering Kacang Mede', 'Rumah Kue Nisa', 'Prabumulih', 65000, 4, 500, 'toples', '1558961363-fa8fdf82db35', true, 88, null,
                'Kue kering lumer dengan taburan kacang mede panggang pilihan. Menggunakan butter premium dan tanpa pengawet. Isi toples 500 gram, cocok untuk hantaran.'],
            ['Makanan & Camilan', 'Cookies Cokelat Lumer', 'Rumah Kue Nisa', 'Prabumulih', 45000, 30, 300, 'toples', '1499636136210-6f4ee915583e', false, 57, null,
                'Soft cookies dengan potongan dark chocolate yang lumer di setiap gigitan. Dipanggang setiap hari sesuai pesanan.'],
            ['Makanan & Camilan', 'Nasi Minyak Rempah Frozen', 'Dapur Wong Kito', 'Palembang', 35000, 25, 400, 'porsi', '1512058564366-18510be2db19', false, 19, null,
                'Nasi minyak khas Palembang dengan rempah lengkap dan daging sapi. Tinggal hangatkan 3 menit di microwave atau dikukus.'],
            ['Minuman', 'Kopi Robusta Semendo 250g', 'Kopi Semendo Lestari', 'Muara Enim', 55000, 60, 250, 'bungkus', '1447933601403-0c6688de566e', true, 175, 'https://www.youtube.com/watch?v=xYz8zvpL0aM',
                'Biji kopi robusta dari dataran tinggi Semendo yang dipetik merah dan diproses natural. Karakter rasa cokelat, karamel, dan sedikit rempah. Tersedia dalam bentuk biji atau bubuk (tulis di catatan pesanan).'],
            ['Minuman', 'Kopi Susu Gula Aren 1 Liter', 'Kedai Kopi Pagi', 'Palembang', 75000, 15, 1100, 'botol', '1495474472287-4d71bcdd2085', false, 96, null,
                'Kopi susu literan dengan espresso robusta lokal dan gula aren asli. Tahan 5 hari di kulkas. Cocok untuk stok di rumah atau kantor.'],
            ['Minuman', 'Madu Hutan Asli Sumatera 500ml', 'Madu Rimba Musi', 'Musi Banyuasin', 120000, 3, 700, 'botol', '1558642452-9d2a7deb7f62', true, 143, null,
                'Madu hutan liar dari lebah Apis dorsata yang dipanen secara lestari oleh petani madu Musi Banyuasin. Tanpa campuran gula, sudah lolos uji kadar air.'],
            ['Minuman', 'Teh Herbal Serai Jahe', 'Herbalia Nusantara', 'Pagar Alam', 32000, 50, 150, 'kotak', '1564890369478-c89ca6d9cde9', false, 61, null,
                'Racikan teh hitam Pagar Alam dengan serai dan jahe merah kering. Menghangatkan badan dan membantu meredakan masuk angin. Isi 20 kantong celup.'],
            ['Kerajinan Tangan', 'Vas Gerabah Minimalis (Set 3)', 'Gerabah Kito', 'Ogan Ilir', 135000, 12, 2000, 'set', '1565193566173-7a0ee3dbe261', false, 22, null,
                'Satu set tiga vas gerabah dengan finishing doff natural. Dibentuk manual oleh pengrajin di Ogan Ilir. Cocok untuk dekorasi ruang tamu bergaya minimalis.'],
            ['Kerajinan Tangan', 'Meja Samping Kayu Jati Mini', 'Kayu Jati Karya', 'Lubuklinggau', 450000, 6, 6000, 'unit', '1611486212557-88be5ff6f941', true, 9, null,
                'Meja samping dari kayu jati solid dengan rak bawah untuk buku atau majalah. Finishing natural oil, kuat dan tahan rayap. Ukuran 45 x 35 x 55 cm.'],
            ['Fashion & Aksesoris', 'Tas Anyaman Purun Bulat', 'Anyam Purun Pedamaran', 'Ogan Komering Ilir', 165000, 18, 400, 'pcs', '1590874103328-eac38a683ce7', true, 71, null,
                'Tas jinjing dari anyaman purun, tanaman rawa khas Pedamaran, dengan tali kulit sintetis. Ringan, kuat, dan setiap tas dianyam tangan oleh ibu-ibu pengrajin.'],
            ['Fashion & Aksesoris', 'Tas Kulit Wanita Handmade', 'Kulit Prima Craft', 'Palembang', 385000, 8, 600, 'pcs', '1584917865442-de89df76afd3', false, 27, null,
                'Tas tangan wanita dari kulit sapi asli dengan jahitan tangan rapi. Dilengkapi tali selempang yang dapat dilepas. Garansi jahitan 6 bulan.'],
            ['Fashion & Aksesoris', 'Gelang Perak Motif Songket', 'Perak Songket Kito', 'Palembang', 210000, 10, 50, 'pcs', '1606760227091-3dd870d97f1d', false, 14, null,
                'Gelang perak 925 dengan ukiran motif songket Palembang. Dibuat oleh pengrajin perak turun-temurun. Ukuran dapat disesuaikan.'],
            ['Kecantikan & Perawatan', 'Sabun Herbal Lavender Handmade', 'Sabun Alami Kenanga', 'Palembang', 22000, 70, 100, 'batang', '1600857544200-b2f666a9a2ec', false, 118, null,
                'Sabun cold process dengan minyak kelapa murni, shea butter, dan essential oil lavender. Lembut di kulit, cocok untuk kulit sensitif.'],
            ['Kecantikan & Perawatan', 'Sabun Batang Kopi & Oat', 'Sabun Alami Kenanga', 'Palembang', 25000, 0, 100, 'batang', '1607006344380-b6775a0824a7', false, 80, null,
                'Sabun scrub alami dari ampas kopi Semendo dan oat untuk mengangkat sel kulit mati. Wangi kopi yang menenangkan.'],
        ])->map(fn ($p) => Product::create([
            'category_id' => $cat[$p[0]]->id,
            'name' => $p[1],
            'umkm_name' => $p[2],
            'umkm_city' => $p[3],
            'price' => $p[4],
            'stock' => $p[5],
            'weight' => $p[6],
            'unit' => $p[7],
            'image' => sprintf(self::IMG, $p[8]),
            'is_featured' => $p[9],
            'sold_count' => $p[10],
            'video_url' => $p[11],
            'description' => $p[12],
            'is_active' => true,
        ]));

        /* ---------------- Pesanan contoh (berbagai status) ---------------- */
        [$reizan, $siti, $budi] = [$buyers[0], $buyers[1], $buyers[2]];
        $proof = $this->makeProofImage();

        $reizanOrder1 = $this->order($reizan, [[0, 2], [6, 1]], OrderStatus::Completed, 9, $admin, $proof);
        $reizanOrder2 = $this->order($reizan, [[12, 1]], OrderStatus::Shipped, 4, $admin, $proof);
        $this->order($reizan, [[8, 1], [3, 1]], OrderStatus::AwaitingPayment, 1, $admin);
        $this->order($reizan, [[1, 3]], OrderStatus::Pending, 0, $admin);
        $this->order($siti, [[7, 2], [9, 1]], OrderStatus::PaymentReview, 0, $admin, $proof);
        $this->order($siti, [[10, 1]], OrderStatus::Paid, 2, $admin, $proof);
        $this->order($siti, [[4, 2]], OrderStatus::Completed, 6, $admin, $proof);
        $this->order($siti, [[9, 1]], OrderStatus::AwaitingPayment, 2, $admin);
        $this->order($budi, [[15, 4], [2, 2]], OrderStatus::Pending, 0, $admin);
        $this->order($budi, [[13, 1]], OrderStatus::Rejected, 3, $admin);
        $this->order($budi, [[0, 1], [11, 1]], OrderStatus::Completed, 12, $admin, $proof);
        $this->order($budi, [[6, 2]], OrderStatus::Completed, 1, $admin, $proof);

        /* ---------------- Pengumuman ---------------- */
        $announcements = [
            ['Selamat Datang di Pasar UMKM!', 'info', true, '1542838132-92c53300491e', 'https://www.youtube.com/watch?v=1Iu-_PTFB5U',
                "Pasar UMKM adalah wadah digital bagi pelaku usaha mikro, kecil, dan menengah di Sumatera Selatan untuk menjangkau pembeli lebih luas.\n\nSetiap produk yang Anda beli langsung mendukung perekonomian keluarga pengrajin dan produsen lokal. Untuk mulai berbelanja, daftarkan akun Anda dan tunggu verifikasi admin (maksimal 1x24 jam).\n\nTonton video di bawah untuk melihat semangat pasar lokal UMKM Indonesia."],
            ['Promo Gratis Ongkir Belanja Minimal Rp250.000', 'promo', false, '1488459716781-31db52582fe9', null,
                "Nikmati gratis ongkos kirim untuk setiap pesanan dengan total belanja minimal Rp250.000. Promo berlaku untuk seluruh produk dan seluruh wilayah pengiriman.\n\nTidak perlu kode voucher: potongan ongkir otomatis diterapkan saat checkout."],
            ['Batas Waktu Pembayaran 1x24 Jam', 'penting', false, null, null,
                "Setelah pesanan Anda diterima admin, mohon lakukan pembayaran dan unggah bukti transfer dalam waktu 1x24 jam.\n\nPesanan yang melewati batas waktu akan dibatalkan otomatis oleh sistem dan stok produk dikembalikan agar dapat dibeli pembeli lain."],
            ['Liputan UMKM Palembang di RRI', 'info', false, '1556679343-c7306c1976bc', 'https://www.youtube.com/watch?v=oXSxEauCBVg',
                'Beberapa mitra UMKM Pasar UMKM tampil dalam program Mozaik Indonesia Edisi UMKM di RRI Palembang. Simak cerita perjuangan mereka membangun usaha dari dapur rumah hingga menembus pasar digital.'],
            ['UMKM Gerabah Kito Resmi Bergabung', 'info', false, '1611486212557-88be5ff6f941', null,
                "Sambut kehadiran Gerabah Kito, pengrajin kayu dan gerabah asal Ogan Ilir yang kini memasarkan produknya lewat Pasar UMKM.\n\nSetiap karya dibuat manual satu per satu, jadi detail serat kayu atau tekstur gerabah bisa sedikit berbeda antar unit — itulah yang membuatnya istimewa."],
            ['Cara Melacak Status Pesanan Anda', 'info', false, null, null,
                "Setelah checkout, Anda bisa memantau pesanan kapan saja di menu \"Pesanan Saya\". Setiap tahap — mulai diterima admin, menunggu pembayaran, diproses, dikirim, hingga selesai — ditampilkan sebagai garis waktu.\n\nHalaman ini juga otomatis memperbarui diri begitu admin mengubah status, tanpa perlu Anda memuat ulang halaman."],
            ['Promo Spesial Minuman: Diskon 10%', 'promo', false, '1447933601403-0c6688de566e', null,
                "Nikmati potongan 10% untuk semua produk kategori Minuman — kopi, teh herbal, hingga madu hutan — selama periode promo berlangsung.\n\nPotongan berlaku otomatis di halaman checkout, tidak perlu memasukkan kode apa pun."],
            ['Pembaruan Kebijakan Pengembalian Dana', 'penting', false, null, null,
                "Mulai bulan ini, pengajuan pengembalian dana untuk pesanan yang dibatalkan admin akan diproses maksimal 3 hari kerja ke rekening pengirim yang tercatat pada bukti transfer.\n\nJika dalam 3 hari kerja dana belum diterima, silakan hubungi admin dengan menyertakan kode pesanan."],
            ['Pasar UMKM Capai 100 Pesanan Pertama!', 'info', false, '1621939514649-280e2ee25f60', null,
                "Terima kasih kepada seluruh pembeli dan mitra UMKM — Pasar UMKM baru saja melewati 100 pesanan sejak pertama kali diluncurkan.\n\nPencapaian ini adalah hasil kepercayaan Anda berbelanja produk lokal. Mari terus dukung UMKM Sumatera Selatan!"],
            ['Jadwal Operasional Selama Libur Nasional', 'penting', false, null, null,
                "Selama periode libur nasional, verifikasi pesanan dan pembayaran mungkin diproses lebih lambat dari biasanya (maksimal 2x24 jam, bukan 1x24 jam).\n\nPengiriman dari mitra UMKM juga dapat tertunda mengikuti jadwal operasional jasa ekspedisi selama libur. Mohon pengertiannya."],
            ['Tips Menyimpan Camilan Kering Agar Tetap Renyah', 'info', false, '1558961363-fa8fdf82db35', null,
                "Simpan keripik dan kue kering di wadah kedap udara, jauh dari sinar matahari langsung, dan hindari membuka kemasan terlalu sering.\n\nKalau sudah mulai melempem, panggang sebentar di oven suhu rendah (±100°C) selama 5 menit untuk mengembalikan kerenyahannya."],
            ['Promo Member Baru: Potongan Ongkir Tambahan', 'promo', false, '1606760227091-3dd870d97f1d', null,
                "Pembeli yang baru pertama kali bertransaksi mendapat potongan ongkos kirim tambahan di luar promo gratis ongkir reguler.\n\nBerlaku otomatis untuk pesanan pertama setelah akun Anda diverifikasi admin."],
        ];

        foreach ($announcements as $i => $a) {
            Announcement::create([
                'user_id' => $admin->id,
                'title' => $a[0],
                'type' => $a[1],
                'is_pinned' => $a[2],
                'image' => $a[3] ? sprintf(self::IMG, $a[3]) : null,
                'video_url' => $a[4],
                'content' => $a[5],
                'is_published' => true,
                'published_at' => now()->subDays($i * 2 + 1),
            ]);
        }

        // Notifikasi contoh: satu notifikasi "sungguhan" (lewat notify(), selalu belum dibaca)
        // ditambah riwayat notifikasi historis yang mencerminkan perjalanan status pesanan
        // Reizan di atas, supaya daftar notifikasi punya cukup data untuk ditampilkan berhalaman.
        $reizan->notify(new StatusNotification('Pendaftaran diterima', 'Akun Anda telah aktif. Selamat berbelanja produk UMKM!', route('products.index'), 'success'));

        $this->notifyHistory($reizan, 'Pesanan diterima',
            "Pesanan {$reizanOrder1->code} diterima. Silakan bayar ".rupiah($reizanOrder1->total).' sebelum '.$reizanOrder1->payment_due_at->translatedFormat('d M Y H:i').'.',
            route('orders.show', $reizanOrder1), 'success', $reizanOrder1->created_at->copy()->addHours(2));

        $this->notifyHistory($reizan, 'Pembayaran diterima',
            "Pembayaran untuk {$reizanOrder1->code} telah kami terima. Pesanan sedang diproses UMKM.",
            route('orders.show', $reizanOrder1), 'success', $reizanOrder1->created_at->copy()->addHours(10));

        $this->notifyHistory($reizan, 'Pesanan dikirim',
            "Pesanan {$reizanOrder1->code} sedang dikirim. Nomor resi: {$reizanOrder1->tracking_number}.",
            route('orders.show', $reizanOrder1), 'info', $reizanOrder1->created_at->copy()->addDay());

        $this->notifyHistory($reizan, 'Pesanan selesai',
            "Pesanan {$reizanOrder1->code} telah selesai. Terima kasih telah mendukung UMKM!",
            route('orders.show', $reizanOrder1), 'success', $reizanOrder1->completed_at);

        $this->notifyHistory($reizan, 'Pesanan diterima',
            "Pesanan {$reizanOrder2->code} diterima. Silakan bayar ".rupiah($reizanOrder2->total).' sebelum '.$reizanOrder2->payment_due_at->translatedFormat('d M Y H:i').'.',
            route('orders.show', $reizanOrder2), 'success', $reizanOrder2->created_at->copy()->addHours(2), read: false);

        $this->notifyHistory($reizan, 'Pesanan dikirim',
            "Pesanan {$reizanOrder2->code} sedang dikirim. Nomor resi: {$reizanOrder2->tracking_number}.",
            route('orders.show', $reizanOrder2), 'info', $reizanOrder2->shipped_at, read: false);

        // Statistik beranda (HomeController) di-cache 10 menit. Kalau tabelnya baru saja
        // dihapus & diisi ulang (migrate:fresh --seed), bersihkan cache lama di sini supaya
        // beranda tidak menampilkan angka basi (0) sampai 10 menit habis dengan sendirinya.
        Cache::forget('home.stats');
    }

    /**
     * @param  array<int, array{0:int,1:int}>  $lines  [index produk, qty]
     */
    private function order(User $buyer, array $lines, OrderStatus $status, int $daysAgo, User $admin, ?string $proof = null): Order
    {
        $products = Product::orderBy('id')->get();
        $created = now()->subDays($daysAgo)->subHours(rand(1, 8));

        $items = collect($lines)->map(function ($l) use ($products) {
            $p = $products[$l[0]];

            return ['product_id' => $p->id, 'product_name' => $p->name, 'umkm_name' => $p->umkm_name, 'price' => $p->price, 'quantity' => $l[1], 'subtotal' => $p->price * $l[1]];
        });

        $subtotal = $items->sum('subtotal');
        $shipping = $subtotal >= config('umkm.shipping.free_min') ? 0 : config('umkm.shipping.flat');
        $passed = fn (OrderStatus $s) => $status->step() >= $s->step() && $status->step() !== -1;

        $order = Order::create([
            'code' => 'INV-'.$created->format('Ymd').'-'.strtoupper(substr(md5(uniqid()), 0, 5)),
            'user_id' => $buyer->id,
            'status' => $status,
            'subtotal' => $subtotal,
            'shipping_cost' => $shipping,
            'total' => $subtotal + $shipping,
            'recipient_name' => $buyer->name,
            'recipient_phone' => $buyer->phone,
            'shipping_address' => $buyer->address,
            'notes' => null,
            'rejection_reason' => $status === OrderStatus::Rejected ? 'Stok produk sedang kosong di gudang UMKM.' : null,
            'verified_by' => $status === OrderStatus::Pending ? null : $admin->id,
            'verified_at' => $status === OrderStatus::Pending ? null : $created->copy()->addHours(2),
            'payment_due_at' => match (true) {
                $status === OrderStatus::AwaitingPayment => now()->addHours(20), // masih dalam batas waktu
                $passed(OrderStatus::AwaitingPayment) => $created->copy()->addHours(26),
                default => null,
            },
            'paid_at' => $passed(OrderStatus::Paid) ? $created->copy()->addHours(6) : null,
            'shipped_at' => $passed(OrderStatus::Shipped) ? $created->copy()->addDay() : null,
            'tracking_number' => $passed(OrderStatus::Shipped) ? 'JNE'.rand(1000000000, 9999999999) : null,
            'completed_at' => $status === OrderStatus::Completed ? $created->copy()->addDays(3) : null,
            'created_at' => $created,
            'updated_at' => $created,
        ]);

        $order->items()->createMany($items->all());

        if ($proof && $passed(OrderStatus::PaymentReview)) {
            $order->payments()->create([
                'user_id' => $buyer->id,
                'bank_name' => 'BCA',
                'account_name' => $buyer->name,
                'amount' => $order->total,
                'transfer_date' => $created->copy()->addHours(4)->toDateString(),
                'proof_path' => $proof,
                'status' => $status === OrderStatus::PaymentReview ? PaymentStatus::Pending : PaymentStatus::Approved,
                'verified_by' => $status === OrderStatus::PaymentReview ? null : $admin->id,
                'verified_at' => $status === OrderStatus::PaymentReview ? null : $created->copy()->addHours(6),
                'created_at' => $created->copy()->addHours(4),
            ]);
        }

        return $order;
    }

    /**
     * Menyisipkan satu baris riwayat notifikasi langsung ke tabel `notifications`,
     * dengan `created_at`/`read_at` yang bisa diatur bebas (beda dengan notify()
     * bawaan yang selalu memakai waktu saat ini dan selalu belum dibaca). Dipakai
     * supaya data contoh terlihat seperti riwayat asli, bukan dibuat sekaligus.
     */
    private function notifyHistory(User $user, string $title, string $message, ?string $url, string $type, Carbon $createdAt, bool $read = true): void
    {
        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(),
            'type' => StatusNotification::class,
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => json_encode(compact('title', 'message', 'url', 'type')),
            'read_at' => $read ? $createdAt->copy()->addHour() : null,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }

    /** Membuat gambar bukti transfer contoh (GD) agar demo verifikasi pembayaran lengkap. */
    private function makeProofImage(): string
    {
        $path = 'payments/contoh-bukti-transfer.png';
        $img = imagecreatetruecolor(600, 800);
        $bg = imagecolorallocate($img, 248, 250, 252);
        $blue = imagecolorallocate($img, 0, 84, 166);
        $dark = imagecolorallocate($img, 30, 41, 59);
        $muted = imagecolorallocate($img, 100, 116, 139);
        $green = imagecolorallocate($img, 22, 163, 74);
        imagefilledrectangle($img, 0, 0, 600, 800, $bg);
        imagefilledrectangle($img, 0, 0, 600, 120, $blue);
        imagestring($img, 5, 30, 45, 'm-BANKING  -  BUKTI TRANSFER', imagecolorallocate($img, 255, 255, 255));
        imagefilledellipse($img, 300, 220, 110, 110, $green);
        imagestring($img, 5, 262, 212, 'BERHASIL', imagecolorallocate($img, 255, 255, 255));
        $rows = ['Tanggal' => now()->format('d/m/Y H:i'), 'Rekening Tujuan' => '8210 1234 56', 'Nama Penerima' => 'KOPERASI PASAR UMKM', 'Bank' => 'BCA', 'Keterangan' => 'Pembayaran Pesanan', 'Status' => 'SUKSES'];
        $y = 320;
        foreach ($rows as $label => $value) {
            imagestring($img, 4, 40, $y, $label, $muted);
            imagestring($img, 5, 300, $y, $value, $dark);
            imageline($img, 40, $y + 35, 560, $y + 35, imagecolorallocate($img, 226, 232, 240));
            $y += 60;
        }
        imagestring($img, 3, 150, 740, '(contoh bukti transfer - data demo)', $muted);

        ob_start();
        imagepng($img);
        Storage::disk('public')->put($path, ob_get_clean());
        imagedestroy($img);

        return $path;
    }
}
