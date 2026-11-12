<?php

namespace App\Enums;

enum PlanOrderStatus: string
{
    case PendingPayment = 'pending_payment';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Menunggu Pembayaran',
            self::Submitted => 'Menunggu Konfirmasi',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
        };
    }
}
