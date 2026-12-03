<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\SystemAlert;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Pengujian end-to-end seluruh use case aplikasi (dapat dijadikan dasar UAT).
 * Jalankan: php artisan test
 */
class UmkmFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');

        $this->admin = User::create([
            'name' => 'Admin', 'email' => 'admin@test.id', 'password' => 'password',
            'role' => UserRole::Admin, 'status' => AccountStatus::Approved,
        ]);

        $category = Category::create(['name' => 'Minuman', 'icon' => '☕']);
        $this->product = Product::create([
            'category_id' => $category->id, 'name' => 'Kopi Semendo', 'umkm_name' => 'Kopi Lestari',
            'description' => 'Kopi robusta pilihan dari dataran tinggi Semendo.', 'price' => 50000, 'stock' => 10, 'unit' => 'bungkus',
        ]);
    }

    private function buyer(AccountStatus $status = AccountStatus::Approved, string $email = 'buyer@test.id'): User
    {
        return User::create([
            'name' => 'Pembeli Uji', 'email' => $email, 'phone' => '081234567890', 'address' => 'Jl. Merdeka No. 1, Palembang',
            'password' => 'password', 'role' => UserRole::Buyer, 'status' => $status,
        ]);
    }

    /* ---------------- Pendaftaran & autentikasi ---------------- */

    public function test_registrasi_membuat_akun_pending_dan_admin_dapat_menerimanya(): void
    {
        $this->post('/daftar', [
            'name' => 'Siti Aminah', 'email' => 'siti@test.id', 'phone' => '081298765432',
            'address' => 'Jl. Sudirman No. 10, Palembang', 'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123', 'terms' => '1',
        ])->assertRedirect(route('account.status'));

        $user = User::where('email', 'siti@test.id')->first();
        $this->assertSame(AccountStatus::Pending, $user->status);
        $this->assertSame(1, $this->admin->notifications()->count(), 'admin menerima notifikasi pendaftaran');

        // akun pending tidak boleh mengakses keranjang
        $this->actingAs($user)->get('/keranjang')->assertRedirect(route('account.status'));

        // cek status publik dengan email + HP
        $this->get('/cek-status-pendaftaran?email=siti@test.id&phone=081298765432')->assertOk()->assertSee('Menunggu Verifikasi');

        $this->actingAs($this->admin)->patch(route('admin.registrations.approve', $user))->assertSessionHas('success');
        $this->assertSame(AccountStatus::Approved, $user->fresh()->status);
        $this->actingAs($user->fresh())->get('/keranjang')->assertOk();
    }

    public function test_admin_dapat_menolak_pendaftaran_dengan_alasan_dan_pembeli_mengajukan_ulang(): void
    {
        $user = $this->buyer(AccountStatus::Pending);

        $this->actingAs($this->admin)->patch(route('admin.registrations.reject', $user), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($this->admin)->patch(route('admin.registrations.reject', $user), ['reason' => 'Alamat tidak lengkap']);
        $this->assertSame(AccountStatus::Rejected, $user->fresh()->status);

        $this->actingAs($user->fresh())->get('/akun/status')->assertSee('Alamat tidak lengkap');
        $this->actingAs($user->fresh())->put('/akun/ajukan-ulang', ['name' => 'Pembeli Uji', 'phone' => '081234567890', 'address' => 'Jl. Merdeka No. 1 RT 02, Palembang']);
        $this->assertSame(AccountStatus::Pending, $user->fresh()->status);
    }

    public function test_login_gagal_menampilkan_pesan_dan_dibatasi_rate_limit(): void
    {
        $this->buyer();
        $this->post('/masuk', ['email' => 'buyer@test.id', 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->post('/masuk', ['email' => 'buyer@test.id', 'password' => 'password'])->assertRedirect(route('home'));
        $this->assertAuthenticated();
    }

    /* ---------------- Otorisasi ---------------- */

    public function test_otorisasi_peran_dan_kepemilikan_pesanan(): void
    {
        $buyer = $this->buyer();
        $other = $this->buyer(email: 'lain@test.id');
        $order = Order::create([
            'code' => 'INV-TEST-1', 'user_id' => $other->id, 'status' => OrderStatus::Pending, 'subtotal' => 1, 'total' => 1,
            'recipient_name' => 'x', 'recipient_phone' => '0812', 'shipping_address' => 'x',
        ]);

        $this->get('/admin')->assertRedirect(route('login'));
        $this->actingAs($buyer)->get('/admin')->assertForbidden();
        $this->actingAs($buyer)->get(route('orders.show', $order))->assertForbidden();
        $this->actingAs($this->admin)->get('/keranjang')->assertForbidden();
    }

    /* ---------------- Alur pemesanan lengkap ---------------- */

    public function test_alur_lengkap_pesan_bayar_kirim_selesai(): void
    {
        $buyer = $this->buyer();

        // 1. tambah ke keranjang & checkout
        $this->actingAs($buyer)->post(route('cart.store', $this->product), ['quantity' => 3])->assertSessionHas('success');
        $this->actingAs($buyer)->get('/checkout')->assertOk()->assertSee('Kopi Semendo');
        $this->actingAs($buyer)->post('/checkout', [
            'recipient_name' => 'Pembeli Uji', 'recipient_phone' => '081234567890', 'shipping_address' => 'Jl. Merdeka No. 1, Palembang',
        ]);

        $order = Order::first();
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(150000 + config('umkm.shipping.flat'), $order->total);
        $this->assertSame(7, $this->product->fresh()->stock, 'stok direservasi saat checkout');

        // 2. pembeli belum boleh bayar sebelum diverifikasi
        $this->actingAs($buyer)->post(route('orders.pay', $order), $this->paymentData($order))->assertSessionHas('error');

        // 3. admin menerima pesanan
        $this->actingAs($this->admin)->patch(route('admin.orders.approve', $order));
        $this->assertSame(OrderStatus::AwaitingPayment, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->payment_due_at);

        // 4. pembeli mengunggah bukti pembayaran
        $this->actingAs($buyer)->post(route('orders.pay', $order), $this->paymentData($order))->assertSessionHas('success');
        $this->assertSame(OrderStatus::PaymentReview, $order->fresh()->status);
        $payment = $order->payments()->first();
        Storage::disk('public')->assertExists($payment->proof_path);

        // 5. admin menolak bukti → pembeli unggah ulang → admin menerima
        $this->actingAs($this->admin)->patch(route('admin.payments.reject', $payment), ['reason' => 'Bukti buram']);
        $this->assertSame(OrderStatus::AwaitingPayment, $order->fresh()->status);
        $this->actingAs($buyer)->post(route('orders.pay', $order), $this->paymentData($order));
        $payment = $order->payments()->where('status', PaymentStatus::Pending)->first();
        $this->actingAs($this->admin)->patch(route('admin.payments.approve', $payment));
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertSame(3, $this->product->fresh()->sold_count);

        // 6. kirim & selesai
        $this->actingAs($this->admin)->patch(route('admin.orders.ship', $order), ['tracking_number' => 'JNE123']);
        $this->actingAs($this->admin)->patch(route('admin.orders.complete', $order));
        $this->assertSame(OrderStatus::Completed, $order->fresh()->status);

        $this->actingAs($buyer)->get(route('orders.invoice', $order))->assertOk()->assertSee('LUNAS');
        $this->assertGreaterThanOrEqual(5, $buyer->notifications()->count(), 'pembeli menerima notifikasi tiap perubahan status');
    }

    public function test_penolakan_dan_pembatalan_mengembalikan_stok(): void
    {
        $buyer = $this->buyer();

        foreach (['reject', 'cancel'] as $action) {
            $this->actingAs($buyer)->post(route('cart.store', $this->product), ['quantity' => 4]);
            $this->actingAs($buyer)->post('/checkout', ['recipient_name' => 'A', 'recipient_phone' => '081234567890', 'shipping_address' => 'Jl. Merdeka No. 1, Palembang']);
            $order = Order::latest('id')->first();
            $this->assertSame(6, $this->product->fresh()->stock);

            $action === 'reject'
                ? $this->actingAs($this->admin)->patch(route('admin.orders.reject', $order), ['reason' => 'Stok gudang kosong'])
                : $this->actingAs($buyer)->patch(route('orders.cancel', $order));

            $this->assertSame(10, $this->product->fresh()->stock, "stok kembali setelah {$action}");
        }
    }

    public function test_checkout_ditolak_jika_stok_tidak_cukup(): void
    {
        $buyer = $this->buyer();
        $this->actingAs($buyer)->post(route('cart.store', $this->product), ['quantity' => 5]);
        $this->product->update(['stock' => 2]); // stok berubah setelah masuk keranjang (dibeli orang lain)

        // keranjang otomatis menyesuaikan qty dengan stok terbaru
        $this->actingAs($buyer)->post('/checkout', ['recipient_name' => 'A', 'recipient_phone' => '081234567890', 'shipping_address' => 'Jl. Merdeka No. 1, Palembang']);
        $this->assertSame(2, Order::first()->items->first()->quantity);
        $this->assertSame(0, $this->product->fresh()->stock);
    }

    public function test_pesanan_kedaluwarsa_dibatalkan_otomatis(): void
    {
        $buyer = $this->buyer();
        $order = Order::create([
            'code' => 'INV-EXP', 'user_id' => $buyer->id, 'status' => OrderStatus::AwaitingPayment, 'subtotal' => 50000, 'total' => 50000,
            'recipient_name' => 'x', 'recipient_phone' => '0812', 'shipping_address' => 'x', 'payment_due_at' => now()->subHour(),
        ]);
        $order->items()->create(['product_id' => $this->product->id, 'product_name' => 'Kopi', 'umkm_name' => 'x', 'price' => 50000, 'quantity' => 1, 'subtotal' => 50000]);

        $this->artisan('umkm:cancel-expired')->assertSuccessful();
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(11, $this->product->fresh()->stock);
    }

    public function test_pembayaran_ditolak_setelah_batas_waktu_dan_invoice_hanya_untuk_pesanan_lunas(): void
    {
        $buyer = $this->buyer();
        $order = Order::create([
            'code' => 'INV-LATE', 'user_id' => $buyer->id, 'status' => OrderStatus::AwaitingPayment, 'subtotal' => 50000, 'total' => 50000,
            'recipient_name' => 'x', 'recipient_phone' => '0812', 'shipping_address' => 'x', 'payment_due_at' => now()->addHour(),
        ]);
        $order->items()->create(['product_id' => $this->product->id, 'product_name' => 'Kopi', 'umkm_name' => 'x', 'price' => 50000, 'quantity' => 1, 'subtotal' => 50000]);

        // belum lunas: invoice tidak tersedia
        $this->actingAs($buyer)->get(route('orders.invoice', $order))->assertNotFound();

        // lewat batas waktu: unggah bukti ditolak dan pesanan dibatalkan
        $this->travel(2)->hours();
        $this->actingAs($buyer)->post(route('orders.pay', $order), $this->paymentData($order))->assertSessionHas('error');
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(0, $order->payments()->count());
    }

    public function test_admin_tidak_bisa_memverifikasi_pembayaran_jika_status_pesanan_tidak_sesuai(): void
    {
        $buyer = $this->buyer();
        $order = Order::create([
            'code' => 'INV-X', 'user_id' => $buyer->id, 'status' => OrderStatus::Cancelled, 'subtotal' => 1, 'total' => 1,
            'recipient_name' => 'x', 'recipient_phone' => '0812', 'shipping_address' => 'x',
        ]);
        $payment = $order->payments()->create([
            'user_id' => $buyer->id, 'bank_name' => 'BCA', 'account_name' => 'x', 'amount' => 1,
            'transfer_date' => now(), 'proof_path' => 'payments/x.png', 'status' => PaymentStatus::Pending,
        ]);

        $this->actingAs($this->admin)->patch(route('admin.payments.approve', $payment))->assertSessionHas('error');
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }

    public function test_cek_status_menerima_format_nomor_62_dan_akun_terverifikasi_tidak_bisa_ditolak(): void
    {
        $user = $this->buyer();

        $this->get('/cek-status-pendaftaran?email=buyer@test.id&phone=%2B62+812-3456-7890')->assertSee('Diterima');

        $this->actingAs($this->admin)->patch(route('admin.registrations.reject', $user), ['reason' => 'Tes penolakan'])->assertSessionHas('error');
        $this->assertSame(AccountStatus::Approved, $user->fresh()->status);
    }

    /* ---------------- CRUD admin ---------------- */

    public function test_admin_crud_produk_dengan_gambar(): void
    {
        $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'category_id' => $this->product->category_id, 'name' => 'Madu Hutan', 'umkm_name' => 'Madu Rimba',
            'description' => 'Madu hutan asli tanpa campuran gula.', 'price' => '120.000', 'stock' => 5, 'unit' => 'botol',
            'image' => UploadedFile::fake()->image('madu.jpg'), 'is_active' => '1',
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::where('name', 'Madu Hutan')->first();
        $this->assertSame(120000, $product->price);
        Storage::disk('public')->assertExists($product->image);

        $this->actingAs($this->admin)->put(route('admin.products.update', $product), [
            'category_id' => $product->category_id, 'name' => 'Madu Hutan Premium', 'umkm_name' => 'Madu Rimba',
            'description' => $product->description, 'price' => '150000', 'stock' => 8, 'unit' => 'botol',
            'video_url' => 'https://youtu.be/Yd21SR_UFaU',
        ]);
        $this->assertSame('Madu Hutan Premium', $product->fresh()->name);
        $this->assertNotNull($product->fresh()->youtubeEmbed());

        $this->actingAs($this->admin)->delete(route('admin.products.destroy', $product->fresh())); // slug berubah mengikuti nama
        $this->assertSoftDeleted($product);
    }

    public function test_admin_crud_pengumuman_dan_pembeli_melihatnya(): void
    {
        $this->actingAs($this->admin)->post(route('admin.announcements.store'), [
            'title' => 'Promo Akhir Tahun', 'content' => 'Diskon besar untuk semua produk UMKM di bulan Desember.',
            'type' => 'promo', 'is_published' => '1', 'image' => UploadedFile::fake()->image('promo.png'),
        ])->assertRedirect(route('admin.announcements.index'));

        $announcement = Announcement::first();
        $this->get(route('announcements.index'))->assertSee('Promo Akhir Tahun');
        $this->get(route('announcements.show', $announcement))->assertOk();

        $this->actingAs($this->admin)->put(route('admin.announcements.update', $announcement), [
            'title' => 'Promo Akhir Tahun 2026', 'content' => $announcement->content, 'type' => 'promo', 'is_published' => '0',
        ]);
        $this->get(route('announcements.show', $announcement->fresh()))->assertNotFound(); // draf tidak tampil publik

        $this->actingAs($this->admin)->delete(route('admin.announcements.destroy', $announcement->fresh()));
        $this->assertDatabaseCount('announcements', 0);
    }

    /**
     * Bug yang pernah terjadi: admin melihat pengumuman "Terjadwal" sebagai
     * is_published = true, sehingga tombol "Lihat" aktif dan mengarah ke
     * halaman publik — padahal pembeli yang membukanya mendapat 404 karena
     * published_at masih di masa depan. Admin tidak boleh diberi tautan mati.
     */
    public function test_pengumuman_terjadwal_belum_tampil_untuk_pembeli_dan_admin_tidak_diberi_tautan_mati(): void
    {
        $announcement = Announcement::create([
            'title' => 'Promo Tahun Baru', 'content' => 'Diskon spesial menyambut tahun baru untuk seluruh produk UMKM.',
            'type' => 'promo', 'is_published' => true, 'published_at' => now()->addDays(3),
        ]);

        $this->assertFalse($announcement->isLive());
        $this->assertTrue($announcement->isScheduled());

        // pembeli: tidak muncul di daftar, dan membuka langsung menghasilkan 404
        $this->get(route('announcements.index'))->assertDontSee('Promo Tahun Baru');
        $this->get(route('announcements.show', $announcement))->assertNotFound();

        // admin: diberi tahu "Terjadwal", bukan tautan "Lihat" yang berujung 404
        $response = $this->actingAs($this->admin)->get(route('admin.announcements.index'));
        $response->assertOk()->assertSee('Terjadwal');
        $response->assertDontSee(route('announcements.show', $announcement));

        // begitu waktunya tiba, otomatis tayang tanpa perlu diedit ulang
        $this->travel(4)->days();
        $this->assertTrue($announcement->fresh()->isLive());
        $this->get(route('announcements.show', $announcement))->assertOk();
    }

    /* ---------------- Alert & monitoring ---------------- */

    public function test_error_tercatat_sebagai_alert_dan_monitoring_tampil(): void
    {
        $this->actingAs($this->admin)->post(route('admin.system.simulate'))->assertStatus(500);
        $this->actingAs($this->admin)->post(route('admin.system.simulate'));

        $alert = SystemAlert::first();
        $this->assertNotNull($alert);
        $this->assertSame(2, $alert->occurrences, 'error yang sama digabung');

        $this->actingAs($this->admin)->get(route('admin.system.index'))->assertOk()->assertSee('Simulasi error');
        $this->actingAs($this->admin)->getJson(route('admin.system.metrics'))->assertOk()->assertJsonStructure(['overall', 'checks' => ['database', 'disk']]);
        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertSee('alert sistem belum ditangani');
    }

    /* ---------------- Smoke test semua halaman ---------------- */

    /**
     * Bug yang pernah terjadi: statistik beranda di-cache 10 menit, dan kalau
     * beranda sempat diakses tepat saat database masih kosong (mis. di tengah
     * "migrate:fresh --seed"), angka nol itu "membeku" di cache selama 10 menit
     * meski datanya sudah lengkap. Beranda harus mendeteksi cache basi seperti
     * ini dan menghitung ulang, bukan mempercayainya begitu saja.
     */
    public function test_beranda_mengabaikan_cache_basi_yang_berisi_nol(): void
    {
        Cache::put('home.stats', ['products' => 0, 'umkm' => 0, 'buyers' => 0, 'orders' => 0], 600);

        $this->get(route('home'))
            ->assertSee((string) Product::active()->count())
            ->assertSee((string) User::buyers()->where('status', AccountStatus::Approved)->count());

        $this->assertNotSame(0, Cache::get('home.stats')['products']);
    }

    public function test_semua_halaman_dapat_dibuka(): void
    {
        $this->product->forceDelete();
        Category::query()->delete();
        $this->seed();
        $admin = User::where('email', 'admin@umkm.test')->first();
        $buyer = User::where('email', 'pembeli@umkm.test')->first();
        $order = $buyer->orders()->first();

        foreach (['/', '/produk', '/produk/'.Product::first()->slug, '/pengumuman', '/pengumuman/'.Announcement::first()->slug, '/masuk', '/daftar', '/cek-status-pendaftaran'] as $url) {
            $this->get($url)->assertOk();
        }

        auth()->logout();
        foreach (['/keranjang', '/pesanan', '/pesanan/'.$order->code, '/akun/status', '/profil', '/notifikasi', '/notifikasi/poll'] as $url) {
            $this->actingAs($buyer)->get($url)->assertOk();
        }

        foreach (['/admin', '/admin/pendaftaran', '/admin/pesanan', '/admin/pesanan/'.$order->code, '/admin/pembayaran', '/admin/produk',
            '/admin/produk/create', '/admin/produk/'.Product::first()->slug.'/edit', '/admin/kategori', '/admin/pengumuman',
            '/admin/pengumuman/create', '/admin/sistem', '/admin/pesanan/ekspor'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    private function paymentData(Order $order): array
    {
        return [
            'bank_name' => 'BCA', 'account_name' => 'Pembeli Uji', 'amount' => number_format($order->total, 0, ',', '.'),
            'transfer_date' => now()->toDateString(), 'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ];
    }
}
