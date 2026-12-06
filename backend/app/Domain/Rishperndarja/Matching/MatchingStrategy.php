<?php

namespace App\Domain\Rishperndarja\Matching;

use App\Domain\Inventari\BatchOfferDTO;

/**
 * Strategy: mënyra si renditen ofertat për një kërkesë.
 * Strategji e re shtohet me një klasë të re (skenari M1), pa ndryshuar RedistributionService.
 */
interface MatchingStrategy
{
    public function name(): string;

    /**
     * @param  BatchOfferDTO[]  $offers
     * @return RankedOffer[] të renditura nga më e mira te më e dobëta
     */
    public function rank(int $requestedQty, float $lat, float $lng, array $offers): array;
}
