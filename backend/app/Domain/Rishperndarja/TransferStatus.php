<?php

namespace App\Domain\Rishperndarja;

enum TransferStatus: string
{
    case PLANNED = 'PLANNED';
    case IN_TRANSIT = 'IN_TRANSIT';
    case DELIVERED = 'DELIVERED';
    case CONFIRMED = 'CONFIRMED';
    case REJECTED = 'REJECTED';
    case CANCELLED = 'CANCELLED';
}
