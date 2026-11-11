<?php

namespace App\Enums;

enum ImportStatus: string
{
    case Uploaded = 'uploaded';
    case Processed = 'processed';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Uploaded => 'Menunggu Simpan',
            self::Processed => 'Selesai',
            self::Failed => 'Gagal',
        };
    }
}
