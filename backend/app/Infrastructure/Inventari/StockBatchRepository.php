<?php

namespace App\Infrastructure\Inventari;

use App\Domain\Inventari\BatchStatus;
use App\Models\StockBatch;
use Illuminate\Support\Collection;

class StockBatchRepository
{
    public function save(StockBatch $batch): StockBatch
    {
        $batch->save();

        return $batch;
    }

    public function find(int $id): StockBatch
    {
        return StockBatch::with(['pharmacy', 'medicine'])->findOrFail($id);
    }

    /** Lexon serinë dhe e bllokon rreshtin deri në fund të transaksionit (skenari R1). */
    public function findForUpdate(int $id): StockBatch
    {
        return StockBatch::whereKey($id)->lockForUpdate()->firstOrFail();
    }

    /**
     * Seritë që mund të ofrohen: bari jo i kontrolluar, sasi e lirë > 0,
     * skadim pas $minExpiry, jo nga barnatorja që kërkon.
     */
    public function findUsable(string $atcCode, string $minExpiry, ?int $excludePharmacyId): Collection
    {
        return StockBatch::with(['pharmacy', 'medicine'])
            ->whereHas('medicine', fn ($q) => $q->where('atc_code', $atcCode)->where('is_controlled', false))
            ->whereHas('pharmacy', fn ($q) => $q->where('is_active', true))
            ->whereIn('status', [BatchStatus::AVAILABLE->value, BatchStatus::NEAR_EXPIRY->value, BatchStatus::RESERVED->value])
            ->whereColumn('quantity', '>', 'reserved_qty')
            ->whereDate('expiry_date', '>=', $minExpiry)
            ->when($excludePharmacyId, fn ($q) => $q->where('pharmacy_id', '!=', $excludePharmacyId))
            ->orderBy('expiry_date')
            ->get();
    }

    /** Seritë aktive që skadojnë deri më $date (për ExpiryMonitor). */
    public function findActiveExpiringBy(string $date): Collection
    {
        return StockBatch::with('medicine')
            ->whereIn('status', [BatchStatus::AVAILABLE->value, BatchStatus::NEAR_EXPIRY->value, BatchStatus::RESERVED->value])
            ->whereDate('expiry_date', '<=', $date)
            ->get();
    }

    public function nearExpiryForPharmacy(int $pharmacyId): Collection
    {
        return StockBatch::with('medicine')
            ->where('pharmacy_id', $pharmacyId)
            ->where('status', BatchStatus::NEAR_EXPIRY->value)
            ->orderBy('expiry_date')
            ->get();
    }

    public function forPharmacy(int $pharmacyId): Collection
    {
        return StockBatch::with('medicine')->where('pharmacy_id', $pharmacyId)->orderBy('expiry_date')->get();
    }
}
