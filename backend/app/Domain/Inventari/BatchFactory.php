<?php

namespace App\Domain\Inventari;

use App\Domain\Inventari\Exceptions\InvalidBatchException;
use App\Models\StockBatch;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Factory: krijon një StockBatch dhe i vendos statusin fillestar sipas datës së skadimit.
 */
class BatchFactory
{
    public function make(int $pharmacyId, int $medicineId, string $lot, int $qty, string $expiry, CarbonInterface $today): StockBatch
    {
        if ($qty <= 0) {
            throw new InvalidBatchException('Sasia duhet të jetë më e madhe se 0.');
        }

        $expiryDate = Carbon::parse($expiry);
        $status = ExpiryPolicy::initialStatus($expiryDate, $today);

        if ($status === BatchStatus::EXPIRED) {
            throw new InvalidBatchException('Nuk mund të regjistrohet seri e skaduar.');
        }

        return new StockBatch([
            'pharmacy_id' => $pharmacyId,
            'medicine_id' => $medicineId,
            'lot_number' => $lot,
            'quantity' => $qty,
            'reserved_qty' => 0,
            'expiry_date' => $expiryDate->toDateString(),
            'status' => $status,
        ]);
    }
}
