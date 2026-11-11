<?php

namespace App\Enums;

enum ImportStatus: string
{
    case Uploaded = 'uploaded';
    case Processed = 'processed';
    case Failed = 'failed';
}
