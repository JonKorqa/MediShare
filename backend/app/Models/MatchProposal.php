<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Koncepti "Match" nga modeli konceptual. Emri ndryshon sepse "match" është fjalë e rezervuar në PHP 8.
 */
class MatchProposal extends Model
{
    protected $fillable = ['shortage_request_id', 'stock_batch_id', 'score', 'distance_km', 'proposed_qty', 'strategy_used'];

    protected $casts = ['score' => 'float', 'distance_km' => 'float'];

    public function request(): BelongsTo
    {
        return $this->belongsTo(ShortageRequest::class, 'shortage_request_id');
    }
}
