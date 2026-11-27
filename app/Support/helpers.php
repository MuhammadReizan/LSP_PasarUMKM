<?php

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

if (! function_exists('rupiah')) {
    /** Format angka menjadi mata uang Rupiah, contoh: Rp 25.000 */
    function rupiah(int|float|null $value): string
    {
        return 'Rp '.number_format((float) $value, 0, ',', '.');
    }
}

if (! function_exists('media_url')) {
    /**
     * Mengembalikan URL publik sebuah media. Mendukung path di disk "public"
     * maupun URL eksternal (misalnya gambar contoh dari seeder).
     */
    function media_url(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://', '//'])) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }
}

if (! function_exists('youtube_embed')) {
    /** Mengubah berbagai format tautan YouTube menjadi URL embed. */
    function youtube_embed(?string $url): ?string
    {
        if (blank($url)) {
            return null;
        }

        $pattern = '~(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|v/))([A-Za-z0-9_-]{11})~';

        if (preg_match($pattern, $url, $matches)) {
            return 'https://www.youtube-nocookie.com/embed/'.$matches[1].'?rel=0';
        }

        return null;
    }
}
