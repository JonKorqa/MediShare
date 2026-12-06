<?php

namespace App\Domain\Inventari;

enum BatchStatus: string
{
    case AVAILABLE = 'AVAILABLE';
    case NEAR_EXPIRY = 'NEAR_EXPIRY';
    case RESERVED = 'RESERVED';
    case DEPLETED = 'DEPLETED';
    case EXPIRED = 'EXPIRED';

    /** Seritë nga të cilat ende mund të rezervohet sasi. */
    public function canReserve(): bool
    {
        return in_array($this, [self::AVAILABLE, self::NEAR_EXPIRY, self::RESERVED], true);
    }
}
