<?php

namespace App\Infrastructure\Rishperndarja;

use App\Domain\Rishperndarja\Matching\RankedOffer;
use App\Models\MatchProposal;

class MatchRepository
{
    public function saveRanked(int $requestId, RankedOffer $ranked, string $strategy): MatchProposal
    {
        return MatchProposal::create([
            'shortage_request_id' => $requestId,
            'stock_batch_id' => $ranked->offer->batchId,
            'score' => $ranked->score,
            'distance_km' => $ranked->distanceKm,
            'proposed_qty' => $ranked->proposedQty,
            'strategy_used' => $strategy,
        ]);
    }

    public function find(int $id): MatchProposal
    {
        return MatchProposal::with('request.medicine')->findOrFail($id);
    }
}
