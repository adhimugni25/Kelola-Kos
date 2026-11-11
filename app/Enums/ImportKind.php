<?php

namespace App\Enums;

enum ImportKind: string
{
    case Rooms = 'rooms';
    case Residents = 'residents';
    case Invoices = 'invoices';
}
