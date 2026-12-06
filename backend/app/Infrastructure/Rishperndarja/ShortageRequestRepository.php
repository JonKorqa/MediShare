<?php

namespace App\Infrastructure\Rishperndarja;

use App\Domain\Rishperndarja\RequestStatus;
use App\Models\ShortageRequest;
use Illuminate\Support\Collection;

class ShortageRequestRepository
{
    public function save(ShortageRequest $request): ShortageRequest
    {
        $request->save();

        return $request;
    }

    public function find(int $id): ShortageRequest
    {
        return ShortageRequest::with(['pharmacy', 'medicine', 'matches'])->findOrFail($id);
    }

    public function updateStatus(ShortageRequest $request, RequestStatus $status): void
    {
        $request->update(['status' => $status]);
    }

    public function openForMedicine(int $medicineId): Collection
    {
        return ShortageRequest::with(['pharmacy', 'medicine'])
            ->where('medicine_id', $medicineId)
            ->where('status', RequestStatus::OPEN->value)
            ->get();
    }
}
