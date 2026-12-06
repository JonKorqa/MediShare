<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SurplusOffer extends Model
{
    protected $fillable = ['stock_batch_id', 'offered_qty', 'offered_at', 'valid_until', 'status'];

    protected $casts = ['offered_at' => 'datetime', 'valid_until' => 'date'];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(StockBatch::class, 'stock_batch_id');
    }
}
