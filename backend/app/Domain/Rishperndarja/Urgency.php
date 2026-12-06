<?php

namespace App\Domain\Rishperndarja;

enum Urgency: string
{
    case LOW = 'LOW';
    case NORMAL = 'NORMAL';
    case CRITICAL = 'CRITICAL';
}
