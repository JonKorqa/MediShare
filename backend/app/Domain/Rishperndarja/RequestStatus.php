<?php

namespace App\Domain\Rishperndarja;

enum RequestStatus: string
{
    case OPEN = 'OPEN';
    case MATCHED = 'MATCHED';
    case FULFILLED = 'FULFILLED';
    case CANCELLED = 'CANCELLED';
}
