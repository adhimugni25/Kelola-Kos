<?php

namespace App\Enums;

enum ImportKind: string
{
    case Rooms = 'rooms';
    case Residents = 'residents';
    case Invoices = 'invoices';

    public function label(): string
    {
        return match ($this) {
            self::Rooms => 'Kamar',
            self::Residents => 'Penghuni',
            self::Invoices => 'Tagihan',
        };
    }
}
