<?php

namespace App\Infrastructure\Inventari;

use App\Models\StockBatch;
use App\Models\SurplusOffer;

class SurplusOfferRepository
{
    /** Një seri ofrohet më së shumti një herë (StockBatch 1 – 0..1 SurplusOffer). */
    public function openFor(StockBatch $batch, string $now): ?SurplusOffer
    {
        if ($batch->offer()->exists()) {
            return null;
        }

        return SurplusOffer::create([
            'stock_batch_id' => $batch->id,
            'offered_qty' => $batch->freeQty(),
            'offered_at' => $now,
            'valid_until' => $batch->expiry_date->copy()->subDays(14)->toDateString(),
            'status' => 'OPEN',
        ]);
    }

    public function closeFor(StockBatch $batch, string $status): void
    {
        SurplusOffer::where('stock_batch_id', $batch->id)->where('status', 'OPEN')->update(['status' => $status]);
    }
}
