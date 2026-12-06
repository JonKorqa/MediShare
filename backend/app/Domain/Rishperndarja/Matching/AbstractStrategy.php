<?php

namespace App\Domain\Rishperndarja\Matching;

use App\Domain\Rishperndarja\Geo;

abstract class AbstractStrategy implements MatchingStrategy
{
    /** Maksimumi i distancës që ka kuptim për transfer brenda ditës. */
    protected const MAX_DISTANCE_KM = 60;

    abstract protected function score(int $daysToExpiry, float $distanceKm, int $coverage): float;

    public function rank(int $requestedQty, float $lat, float $lng, array $offers): array
    {
        $ranked = [];

        foreach ($offers as $offer) {
            $distance = Geo::distanceKm($lat, $lng, $offer->latitude, $offer->longitude);
            if ($distance > static::MAX_DISTANCE_KM) {
                continue;
            }

            $qty = min($requestedQty, $offer->freeQty);
            $coverage = (int) round($qty / $requestedQty * 100);

            $ranked[] = new RankedOffer($offer, $this->score($offer->daysToExpiry, $distance, $coverage), $distance, $qty);
        }

        usort($ranked, fn (RankedOffer $a, RankedOffer $b) => $b->score <=> $a->score);

        return $ranked;
    }
}
