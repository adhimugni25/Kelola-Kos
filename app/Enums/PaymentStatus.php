<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Menunggu Tinjauan',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
        };
    }
}
