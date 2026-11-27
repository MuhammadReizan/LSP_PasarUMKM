<?php

namespace App\Enums;

/**
 * Status pendaftaran akun pembeli.
 * Akun baru selalu "pending" sampai diverifikasi admin.
 */
enum AccountStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Verifikasi',
            self::Approved => 'Diterima',
            self::Rejected => 'Ditolak',
        };
    }

    /** Nama warna Tailwind untuk badge. */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Approved => 'emerald',
            self::Rejected => 'rose',
        };
    }
}
