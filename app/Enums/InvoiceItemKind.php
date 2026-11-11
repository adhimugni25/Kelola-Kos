<?php

namespace App\Enums;

enum InvoiceItemKind: string
{
    case Room = 'room';
    case Service = 'service';
}
