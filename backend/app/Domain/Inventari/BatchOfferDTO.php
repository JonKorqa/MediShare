<?php

namespace App\Domain\Inventari;

/**
 * Të dhënat që Inventari i jep modulit Rishpërndarja. Moduli tjetër nuk sheh modele Eloquent.
 */
final class BatchOfferDTO
{
    public function __construct(
        public readonly int $batchId,
        public readonly int $pharmacyId,
        public readonly string $pharmacyName,
        public readonly float $latitude,
        public readonly float $longitude,
        public readonly int $freeQty,
        public readonly string $expiryDate,
        public readonly int $daysToExpiry,
        public readonly bool $requiresColdChain,
    ) {
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
