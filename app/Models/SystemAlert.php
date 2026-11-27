<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Throwable;

#[Fillable([
    'level', 'message', 'exception', 'file', 'line', 'url', 'method', 'ip',
    'user_id', 'occurrences', 'fingerprint', 'resolved_at',
])]
class SystemAlert extends Model
{
    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnresolved(Builder $query): void
    {
        $query->whereNull('resolved_at');
    }

    /**
     * Mencatat exception menjadi alert. Error yang sama (file + baris + pesan)
     * digabung dan hanya menambah jumlah kemunculan agar tidak membanjiri tabel.
     */
    public static function capture(Throwable $e, string $level = 'error'): void
    {
        $file = Str::after($e->getFile(), base_path().DIRECTORY_SEPARATOR);
        $fingerprint = hash('sha256', get_class($e).'|'.$file.'|'.$e->getLine().'|'.$e->getMessage());
        $request = app()->runningInConsole() ? null : request();

        $alert = static::unresolved()->where('fingerprint', $fingerprint)->first();

        if ($alert) {
            $alert->increment('occurrences');

            return;
        }

        static::create([
            'level' => $level,
            'message' => Str::limit($e->getMessage() ?: class_basename($e), 495),
            'exception' => get_class($e),
            'file' => Str::limit($file, 250),
            'line' => $e->getLine(),
            'url' => $request ? Str::limit($request->fullUrl(), 495) : 'console',
            'method' => $request?->method(),
            'ip' => $request?->ip(),
            'user_id' => auth()->id(),
            'fingerprint' => $fingerprint,
        ]);
    }
}
