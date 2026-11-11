<?php

namespace App\Enums;

enum GenderPolicy: string
{
    case Female = 'female';
    case Male = 'male';
    case Mixed = 'mixed';

    public function label(): string
    {
        return match ($this) {
            self::Female => 'Khusus Putri',
            self::Male => 'Khusus Putra',
            self::Mixed => 'Campur',
        };
    }
}
