<?php

namespace App\Models;

use App\Domain\Rishperndarja\TransferStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transfer extends Model
{
    protected $fillable = ['match_proposal_id', 'reservation_id', 'courier_id', 'quantity', 'status', 'dispatched_at', 'received_at', 'temperature_ok'];

    protected $casts = ['status' => TransferStatus::class, 'dispatched_at' => 'datetime', 'received_at' => 'datetime', 'temperature_ok' => 'boolean'];

    public function match(): BelongsTo
    {
        return $this->belongsTo(MatchProposal::class, 'match_proposal_id');
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class);
    }
}
