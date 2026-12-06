<?php

namespace App\Domain\Inventari;

use Carbon\CarbonInterface;

/**
 * Rregullat e afatit të skadimit (shih Modelin konceptual, seksioni 5).
 */
final class ExpiryPolicy
{
    /** Seria konsiderohet "afër skadimit" kur i kanë mbetur <= 90 ditë. */
    public const NEAR_EXPIRY_DAYS = 90;

    /** Nuk ofrohet seri që skadon për më pak se 14 ditë. */
    public const MIN_SHELF_LIFE_DAYS = 14;

    public static function daysLeft(CarbonInterface $expiry, CarbonInterface $today): int
    {
        return (int) $today->copy()->startOfDay()->diffInDays($expiry->copy()->startOfDay(), false);
    }

    public static function initialStatus(CarbonInterface $expiry, CarbonInterface $today): BatchStatus
    {
        $days = self::daysLeft($expiry, $today);

        if ($days <= 0) {
            return BatchStatus::EXPIRED;
        }

        return $days <= self::NEAR_EXPIRY_DAYS ? BatchStatus::NEAR_EXPIRY : BatchStatus::AVAILABLE;
    }

    public static function isOfferable(CarbonInterface $expiry, CarbonInterface $today): bool
    {
        return self::daysLeft($expiry, $today) >= self::MIN_SHELF_LIFE_DAYS;
    }
}
