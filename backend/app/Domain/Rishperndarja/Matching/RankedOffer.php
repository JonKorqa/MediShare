<?php

namespace App\Domain\Rishperndarja\Matching;

use App\Domain\Inventari\BatchOfferDTO;

final class RankedOffer
{
    public function __construct(
        public readonly BatchOfferDTO $offer,
        public readonly float $score,
        public readonly float $distanceKm,
        public readonly int $proposedQty,
    ) {
    }
}
