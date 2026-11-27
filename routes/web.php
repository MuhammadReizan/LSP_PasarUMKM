<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\RegistrationStatusController;
use App\Http\Controllers\Buyer\CartController;
use App\Http\Controllers\Buyer\CheckoutController;
use App\Http\Controllers\Buyer\OrderController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman publik (tanpa login)
|--------------------------------------------------------------------------
*/
Route::get('/', HomeController::class)->name('home');
Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
Route::get('/produk/{product}', [ProductController::class, 'show'])->name('products.show');
Route::get('/pengumuman', [AnnouncementController::class, 'index'])->name('announcements.index');
Route::get('/pengumuman/{announcement}', [AnnouncementController::class, 'show'])->name('announcements.show');
Route::get('/cek-status-pendaftaran', [RegistrationStatusController::class, 'check'])
    ->middleware('throttle:20,1')
    ->name('registration.check');

/*
|--------------------------------------------------------------------------
| Autentikasi
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/daftar', [RegisterController::class, 'create'])->name('register');
    Route::post('/daftar', [RegisterController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/masuk', [LoginController::class, 'create'])->name('login');
    Route::post('/masuk', [LoginController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [LoginController::class, 'destroy'])->name('logout');

    // Profil & notifikasi (semua peran)
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/kata-sandi', [ProfileController::class, 'password'])->name('profile.password');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifikasi/poll', [NotificationController::class, 'poll'])->name('notifications.poll');
    Route::get('/notifikasi/{id}', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');

    /*
    |----------------------------------------------------------------------
    | Area Pembeli
    |----------------------------------------------------------------------
    */
    Route::middleware('role:buyer')->group(function () {
        Route::get('/akun/status', [RegistrationStatusController::class, 'show'])->name('account.status');
        Route::put('/akun/ajukan-ulang', [RegistrationStatusController::class, 'resubmit'])->name('account.resubmit');

        // fitur transaksi hanya untuk akun yang sudah diterima admin
        Route::middleware('approved')->group(function () {
            Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
            Route::post('/keranjang/{product}', [CartController::class, 'store'])->name('cart.store');
            Route::patch('/keranjang/{product}', [CartController::class, 'update'])->name('cart.update');
            Route::delete('/keranjang/{productId}', [CartController::class, 'destroy'])->name('cart.destroy');

            Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
            Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');

            Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');
            Route::get('/pesanan/{order}', [OrderController::class, 'show'])->name('orders.show');
            Route::get('/pesanan/{order}/status', [OrderController::class, 'status'])->name('orders.status');
            Route::get('/pesanan/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
            Route::patch('/pesanan/{order}/batal', [OrderController::class, 'cancel'])->name('orders.cancel');
            Route::post('/pesanan/{order}/bayar', [OrderController::class, 'pay'])->name('orders.pay');
        });
    });

    /*
    |----------------------------------------------------------------------
    | Area Admin
    |----------------------------------------------------------------------
    */
    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::get('/pendaftaran', [Admin\RegistrationController::class, 'index'])->name('registrations.index');
        Route::patch('/pendaftaran/terima-massal', [Admin\RegistrationController::class, 'bulkApprove'])->name('registrations.bulk-approve');
        Route::patch('/pendaftaran/{user}/terima', [Admin\RegistrationController::class, 'approve'])->name('registrations.approve');
        Route::patch('/pendaftaran/{user}/tolak', [Admin\RegistrationController::class, 'reject'])->name('registrations.reject');

        Route::get('/pesanan', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('/pesanan/ekspor', [Admin\OrderController::class, 'export'])->name('orders.export');
        Route::get('/pesanan/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::patch('/pesanan/{order}/terima', [Admin\OrderController::class, 'approve'])->name('orders.approve');
        Route::patch('/pesanan/{order}/tolak', [Admin\OrderController::class, 'reject'])->name('orders.reject');
        Route::patch('/pesanan/{order}/kirim', [Admin\OrderController::class, 'ship'])->name('orders.ship');
        Route::patch('/pesanan/{order}/selesai', [Admin\OrderController::class, 'complete'])->name('orders.complete');

        Route::get('/pembayaran', [Admin\PaymentController::class, 'index'])->name('payments.index');
        Route::patch('/pembayaran/{payment}/terima', [Admin\PaymentController::class, 'approve'])->name('payments.approve');
        Route::patch('/pembayaran/{payment}/tolak', [Admin\PaymentController::class, 'reject'])->name('payments.reject');

        Route::patch('/produk/{product}/toggle', [Admin\ProductController::class, 'toggle'])->name('products.toggle');
        Route::resource('produk', Admin\ProductController::class)
            ->except('show')
            ->parameters(['produk' => 'product'])
            ->names('products');

        Route::resource('kategori', Admin\CategoryController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['kategori' => 'category'])
            ->names('categories');

        Route::resource('pengumuman', Admin\AnnouncementController::class)
            ->except('show')
            ->parameters(['pengumuman' => 'announcement'])
            ->names('announcements');

        Route::get('/sistem', [Admin\SystemController::class, 'index'])->name('system.index');
        Route::get('/sistem/metrics', [Admin\SystemController::class, 'metrics'])->name('system.metrics');
        Route::post('/sistem/simulasi-error', [Admin\SystemController::class, 'simulate'])->name('system.simulate');
        Route::patch('/sistem/alert/selesai-semua', [Admin\SystemController::class, 'resolveAll'])->name('system.resolve-all');
        Route::patch('/sistem/alert/{alert}', [Admin\SystemController::class, 'resolve'])->name('system.resolve');
    });
});
