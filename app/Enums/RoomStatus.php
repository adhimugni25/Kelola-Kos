<?php

namespace App\Enums;

enum RoomStatus: string
{
    case Available = 'available';
    case Occupied = 'occupied';
    case Booked = 'booked';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Kosong',
            self::Occupied => 'Terisi',
            self::Booked => 'Dipesan',
        };
    }
}
