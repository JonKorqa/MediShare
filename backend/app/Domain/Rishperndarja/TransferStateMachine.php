<?php

namespace App\Domain\Rishperndarja;

use App\Domain\Rishperndarja\Exceptions\IllegalStateTransition;

/**
 * Kalimet e lejuara të Transfer (SAD, Figura 5).
 */
final class TransferStateMachine
{
    private const ALLOWED = [
        'PLANNED' => ['IN_TRANSIT', 'CANCELLED'],
        'IN_TRANSIT' => ['DELIVERED'],
        'DELIVERED' => ['CONFIRMED', 'REJECTED'],
        'CONFIRMED' => [],
        'REJECTED' => [],
        'CANCELLED' => [],
    ];

    public function canMove(TransferStatus $from, TransferStatus $to): bool
    {
        return in_array($to->value, self::ALLOWED[$from->value], true);
    }

    public function assertCanMove(TransferStatus $from, TransferStatus $to): void
    {
        if (! $this->canMove($from, $to)) {
            throw new IllegalStateTransition("Kalimi {$from->value} -> {$to->value} nuk lejohet.");
        }
    }
}
