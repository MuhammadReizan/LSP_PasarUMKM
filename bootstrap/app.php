<?php

use App\Http\Middleware\EnsureAccountApproved;
use App\Http\Middleware\EnsureRole;
use App\Models\SystemAlert;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureRole::class,
            'approved' => EnsureAccountApproved::class,
        ]);

        // pengguna yang sudah login diarahkan ke beranda bila membuka /login atau /daftar
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()?->isAdmin()
            ? route('admin.dashboard')
            : route('home'));
        $middleware->redirectGuestsTo(fn () => route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        /*
         * ALERT NOTIFICATION: setiap exception yang tidak tertangani dicatat ke tabel
         * system_alerts dan langsung muncul sebagai alert di dashboard admin.
         * Dibungkus try/catch agar pencatatan tidak memicu error baru (mis. saat DB mati).
         */
        $exceptions->report(function (Throwable $e) {
            try {
                SystemAlert::capture($e);
            } catch (Throwable) {
                // database tidak tersedia — error tetap tercatat di storage/logs/laravel.log
            }
        });

        // Sesi formulir kedaluwarsa: tampilkan alert yang ramah, bukan halaman 419
        $exceptions->render(function (TokenMismatchException $e, Request $request) {
            if (! $request->expectsJson()) {
                return back()->withInput($request->except('password', 'password_confirmation', '_token'))
                    ->with('error', 'Sesi formulir telah kedaluwarsa. Silakan kirim ulang.');
            }
        });

        // Upload melebihi post_max_size
        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            if (! $request->expectsJson()) {
                return back()->with('error', 'Ukuran file yang diunggah terlalu besar.');
            }
        });
    })->create();
