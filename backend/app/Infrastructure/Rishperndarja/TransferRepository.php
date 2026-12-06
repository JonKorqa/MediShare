<?php

namespace App\Infrastructure\Rishperndarja;

use App\Domain\Rishperndarja\TransferStatus;
use App\Models\Transfer;

class TransferRepository
{
    public function createPlanned(int $matchId, int $reservationId, int $qty): Transfer
    {
        return Transfer::create([
            'match_proposal_id' => $matchId,
            'reservation_id' => $reservationId,
            'quantity' => $qty,
            'status' => TransferStatus::PLANNED,
        ]);
    }

    public function find(int $id): Transfer
    {
        return Transfer::with(['match.request.medicine', 'courier'])->findOrFail($id);
    }

    public function save(Transfer $transfer): Transfer
    {
        $transfer->save();

        return $transfer;
    }
}
