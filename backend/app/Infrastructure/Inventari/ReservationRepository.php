<?php

namespace App\Infrastructure\Inventari;

use App\Models\Reservation;

class ReservationRepository
{
    public function create(int $batchId, int $qty): Reservation
    {
        return Reservation::create(['stock_batch_id' => $batchId, 'quantity' => $qty, 'status' => Reservation::ACTIVE]);
    }

    public function findActiveForUpdate(int $id): Reservation
    {
        return Reservation::whereKey($id)->where('status', Reservation::ACTIVE)->lockForUpdate()->firstOrFail();
    }

    public function markAs(Reservation $reservation, string $status): void
    {
        $reservation->update(['status' => $status]);
    }
}
