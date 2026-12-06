<?php

namespace App\Application\Inventari;

use App\Domain\Inventari\BatchOfferDTO;

/**
 * Ndërfaqja e ofruar e modulit Inventari (Facade).
 * Moduli Rishpërndarja e përdor vetëm këtë ndërfaqe.
 */
interface InventoryService
{
    /**
     * Para: barnatorja aktive, qty > 0, expiry > sot.
     * Pas: seria ruhet me status AVAILABLE ose NEAR_EXPIRY.
     */
    public function registerBatch(int $pharmacyId, string $atcCode, string $lot, int $qty, string $expiry): array;

    /**
     * Para: atcCode ekziston, qty > 0.
     * Pas: kthehen vetëm seritë e lira, jo të kontrolluara, që skadojnë pas >= 14 ditësh. Gjendja nuk ndryshon.
     *
     * @return BatchOfferDTO[]
     */
    public function findAvailableBatches(string $atcCode, int $qty, ?int $excludePharmacyId = null): array;

    /**
     * Para: qty <= quantity - reservedQty.
     * Pas: reservedQty += qty, statusi RESERVED; përndryshe InsufficientStockException dhe asgjë nuk ndryshon.
     */
    public function reserve(int $batchId, int $qty): int;

    /** Pas: reservedQty zvogëlohet dhe statusi kthehet sipas datës. */
    public function release(int $reservationId): void;

    /** Pas: quantity dhe reservedQty zvogëlohen; nëse quantity = 0 statusi DEPLETED. */
    public function confirmTransfer(int $reservationId): void;

    public function nearExpiryReport(int $pharmacyId): array;

    public function stockOf(int $pharmacyId): array;
}
