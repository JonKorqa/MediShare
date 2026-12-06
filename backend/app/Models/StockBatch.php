<?php

namespace App\Models;

use App\Domain\Inventari\BatchStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class StockBatch extends Model
{
    protected $fillable = ['pharmacy_id', 'medicine_id', 'lot_number', 'quantity', 'reserved_qty', 'expiry_date', 'status'];

    protected $casts = ['expiry_date' => 'date', 'status' => BatchStatus::class, 'quantity' => 'integer', 'reserved_qty' => 'integer'];

    public function pharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class);
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function offer(): HasOne
    {
        return $this->hasOne(SurplusOffer::class);
    }

    public function freeQty(): int
    {
        return $this->quantity - $this->reserved_qty;
    }
}
