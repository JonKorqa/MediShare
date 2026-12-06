<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model
{
    public const ACTIVE = 'ACTIVE';
    public const RELEASED = 'RELEASED';
    public const CONFIRMED = 'CONFIRMED';

    protected $fillable = ['stock_batch_id', 'quantity', 'status'];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(StockBatch::class, 'stock_batch_id');
    }
}
