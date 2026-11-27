<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pembeli yang pendaftarannya belum diterima admin hanya boleh melihat
 * halaman status akun; fitur transaksi (keranjang, checkout, pesanan) dikunci.
 */
class EnsureAccountApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isBuyer() && ! $user->isApproved()) {
            return redirect()->route('account.status')
                ->with('warning', 'Fitur ini dapat digunakan setelah pendaftaran akun Anda diterima admin.');
        }

        return $next($request);
    }
}
