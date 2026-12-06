<?php

namespace App\Application\Inventari;

use App\Domain\Inventari\BatchFactory;
use App\Domain\Inventari\BatchOfferDTO;
use App\Domain\Inventari\BatchStatus;
use App\Domain\Inventari\Exceptions\InsufficientStockException;
use App\Domain\Inventari\ExpiryPolicy;
use App\Infrastructure\Inventari\MedicineRepository;
use App\Infrastructure\Inventari\PharmacyRepository;
use App\Infrastructure\Inventari\ReservationRepository;
use App\Infrastructure\Inventari\StockBatchRepository;
use App\Infrastructure\Inventari\SurplusOfferRepository;
use App\Models\Reservation;
use App\Models\StockBatch;
use Illuminate\Support\Facades\DB;

class InventoryServiceImpl implements InventoryService
{
    public function __construct(
        private readonly StockBatchRepository $batches,
        private readonly MedicineRepository $medicines,
        private readonly PharmacyRepository $pharmacies,
        private readonly ReservationRepository $reservations,
        private readonly SurplusOfferRepository $offers,
        private readonly BatchFactory $factory,
    ) {
    }

    public function registerBatch(int $pharmacyId, string $atcCode, string $lot, int $qty, string $expiry): array
    {
        $pharmacy = $this->pharmacies->findActive($pharmacyId);
        $medicine = $this->medicines->findByAtc($atcCode);

        $batch = $this->factory->make($pharmacy->id, $medicine->id, $lot, $qty, $expiry, now());
        $this->batches->save($batch);

        return $this->toArray($batch->load('medicine'));
    }

    public function findAvailableBatches(string $atcCode, int $qty, ?int $excludePharmacyId = null): array
    {
        $minExpiry = now()->addDays(ExpiryPolicy::MIN_SHELF_LIFE_DAYS)->toDateString();

        return $this->batches->findUsable($atcCode, $minExpiry, $excludePharmacyId)
            ->map(fn (StockBatch $b) => new BatchOfferDTO(
                batchId: $b->id,
                pharmacyId: $b->pharmacy_id,
                pharmacyName: $b->pharmacy->name,
                latitude: $b->pharmacy->latitude,
                longitude: $b->pharmacy->longitude,
                freeQty: $b->freeQty(),
                expiryDate: $b->expiry_date->toDateString(),
                daysToExpiry: ExpiryPolicy::daysLeft($b->expiry_date, now()),
                requiresColdChain: $b->medicine->requires_cold_chain,
            ))
            ->values()
            ->all();
    }

    public function reserve(int $batchId, int $qty): int
    {
        // Transaksion + bllokim i rreshtit: dy rezervime paralele nuk e kalojnë stokun (R1).
        return DB::transaction(function () use ($batchId, $qty) {
            $batch = $this->batches->findForUpdate($batchId);

            if (! $batch->status->canReserve() || $qty <= 0 || $qty > $batch->freeQty()) {
                throw new InsufficientStockException(
                    "Seria {$batch->lot_number} ka vetëm {$batch->freeQty()} copë të lira."
                );
            }

            $batch->reserved_qty += $qty;
            $batch->status = BatchStatus::RESERVED;
            $this->batches->save($batch);

            return $this->reservations->create($batch->id, $qty)->id;
        });
    }

    public function release(int $reservationId): void
    {
        DB::transaction(function () use ($reservationId) {
            $reservation = $this->reservations->findActiveForUpdate($reservationId);
            $batch = $this->batches->findForUpdate($reservation->stock_batch_id);

            $batch->reserved_qty -= $reservation->quantity;
            if ($batch->reserved_qty === 0) {
                $batch->status = ExpiryPolicy::initialStatus($batch->expiry_date, now());
            }
            $this->batches->save($batch);
            $this->reservations->markAs($reservation, Reservation::RELEASED);
        });
    }

    public function confirmTransfer(int $reservationId): void
    {
        DB::transaction(function () use ($reservationId) {
            $reservation = $this->reservations->findActiveForUpdate($reservationId);
            $batch = $this->batches->findForUpdate($reservation->stock_batch_id);

            $batch->quantity -= $reservation->quantity;
            $batch->reserved_qty -= $reservation->quantity;

            if ($batch->quantity === 0) {
                $batch->status = BatchStatus::DEPLETED;
                $this->offers->closeFor($batch, 'CLOSED');
            } elseif ($batch->reserved_qty === 0) {
                $batch->status = ExpiryPolicy::initialStatus($batch->expiry_date, now());
            }

            $this->batches->save($batch);
            $this->reservations->markAs($reservation, Reservation::CONFIRMED);
        });
    }

    public function nearExpiryReport(int $pharmacyId): array
    {
        return $this->batches->nearExpiryForPharmacy($pharmacyId)->map(fn ($b) => $this->toArray($b))->all();
    }

    public function stockOf(int $pharmacyId): array
    {
        return $this->batches->forPharmacy($pharmacyId)->map(fn ($b) => $this->toArray($b))->all();
    }

    private function toArray(StockBatch $b): array
    {
        return [
            'id' => $b->id,
            'medicine' => $b->medicine->name,
            'atc_code' => $b->medicine->atc_code,
            'lot_number' => $b->lot_number,
            'quantity' => $b->quantity,
            'reserved_qty' => $b->reserved_qty,
            'free_qty' => $b->freeQty(),
            'expiry_date' => $b->expiry_date->toDateString(),
            'days_left' => ExpiryPolicy::daysLeft($b->expiry_date, now()),
            'status' => $b->status->value,
        ];
    }
}
