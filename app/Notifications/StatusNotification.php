<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi in-app (disimpan di tabel notifications) yang dipakai untuk semua
 * perubahan status: akun, pesanan, dan pembayaran. Ditampilkan pada ikon lonceng
 * dan di-polling secara berkala oleh frontend.
 */
class StatusNotification extends Notification
{
    use Queueable;

    /**
     * @param  string  $type  success | info | warning | danger
     */
    public function __construct(
        public string $title,
        public string $message,
        public ?string $url = null,
        public string $type = 'info',
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'type' => $this->type,
        ];
    }
}
