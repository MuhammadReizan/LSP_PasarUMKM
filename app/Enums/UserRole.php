<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Buyer = 'buyer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Buyer => 'Pembeli',
        };
    }
}
