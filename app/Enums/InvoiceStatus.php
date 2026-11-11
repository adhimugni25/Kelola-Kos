<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Unpaid = 'unpaid';
    case PendingReview = 'pending_review';
    case Paid = 'paid';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Belum Bayar',
            self::PendingReview => 'Menunggu Tinjauan',
            self::Paid => 'Lunas',
            self::Rejected => 'Ditolak',
        };
    }
}
