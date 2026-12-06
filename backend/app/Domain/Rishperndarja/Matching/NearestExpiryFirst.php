<?php

namespace App\Domain\Rishperndarja\Matching;

/**
 * Përparësi serive që skadojnë më shpejt, sepse ato përndryshe hidhen.
 */
class NearestExpiryFirst extends AbstractStrategy
{
    public function name(): string
    {
        return 'nearest_expiry';
    }

    protected function score(int $daysToExpiry, float $distanceKm, int $coverage): float
    {
        // më pak ditë = më shumë pikë; distanca dhe mbulimi kanë peshë më të vogël
        return round((120 - min($daysToExpiry, 120)) * 0.6 + $coverage * 0.3 - $distanceKm * 0.1, 2);
    }
}
