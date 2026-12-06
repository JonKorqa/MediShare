<?php

namespace App\Domain\Rishperndarja\Matching;

/**
 * Përparësi barnatores më të afërt (për kërkesat urgjente).
 */
class ShortestDistance extends AbstractStrategy
{
    public function name(): string
    {
        return 'shortest_distance';
    }

    protected function score(int $daysToExpiry, float $distanceKm, int $coverage): float
    {
        return round((static::MAX_DISTANCE_KM - $distanceKm) * 1.5 + $coverage * 0.5, 2);
    }
}
