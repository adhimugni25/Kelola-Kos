<?php

namespace App\Enums;

enum PayMode: string
{
    case Monthly = 'monthly';
    case Upfront = 'upfront';
}
