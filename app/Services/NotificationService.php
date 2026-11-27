<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\StatusNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class NotificationService
{
    public function toUser(User $user, string $title, string $message, ?string $url = null, string $type = 'info'): void
    {
        $this->safely(fn () => $user->notify(new StatusNotification($title, $message, $url, $type)));
    }

    public function toAdmins(string $title, string $message, ?string $url = null, string $type = 'info'): void
    {
        $this->safely(function () use ($title, $message, $url, $type) {
            $admins = User::where('role', UserRole::Admin)->get();
            Notification::send($admins, new StatusNotification($title, $message, $url, $type));
        });
    }

    /** Kegagalan kirim notifikasi tidak boleh menggagalkan transaksi utama. */
    private function safely(callable $callback): void
    {
        try {
            $callback();
        } catch (Throwable $e) {
            Log::warning('Gagal mengirim notifikasi: '.$e->getMessage());
            report($e);
        }
    }
}
