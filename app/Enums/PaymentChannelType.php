<?php

namespace App\Enums;

enum PaymentChannelType: string
{
    case BankTransfer = 'bank_transfer';
    case VirtualAccount = 'virtual_account';
    case Ewallet = 'ewallet';
    case Qris = 'qris';

    public function label(): string
    {
        return match ($this) {
            self::BankTransfer => 'Transfer Bank',
            self::VirtualAccount => 'Virtual Account',
            self::Ewallet => 'E-Wallet',
            self::Qris => 'QRIS',
        };
    }
}
