<?php

namespace App\Models;

use App\Domain\Rishperndarja\RequestStatus;
use App\Domain\Rishperndarja\Urgency;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShortageRequest extends Model
{
    protected $fillable = ['pharmacy_id', 'medicine_id', 'requested_qty', 'urgency', 'needed_by', 'status'];

    protected $casts = ['needed_by' => 'date', 'status' => RequestStatus::class, 'urgency' => Urgency::class];

    public function pharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class);
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function matches(): HasMany
    {
        return $this->hasMany(MatchProposal::class);
    }
}
