<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\RedirectResponse;

/**
 * Exception untuk pelanggaran aturan bisnis (stok habis, status tidak valid, dll).
 * Tidak dicatat sebagai error sistem — cukup ditampilkan sebagai alert ke pengguna.
 */
class BusinessException extends Exception
{
    public function render(): RedirectResponse
    {
        return back()->withInput()->with('error', $this->getMessage());
    }

    public function report(): bool
    {
        return true; // true = sudah "ditangani", jangan diteruskan ke logger/alert
    }
}
