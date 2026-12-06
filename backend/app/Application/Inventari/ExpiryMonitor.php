<?php

namespace App\Application\Inventari;

use App\Application\Common\EventBus;
use App\Domain\Inventari\BatchStatus;
use App\Domain\Inventari\ExpiryPolicy;
use App\Infrastructure\Inventari\StockBatchRepository;
use App\Infrastructure\Inventari\SurplusOfferRepository;

/**
 * Ekzekutohet çdo ditë në 06:00 (routes/console.php).
 * Subject në modelin Observer: publikon BATCH_NEAR_EXPIRY në EventBus.
 */
class ExpiryMonitor
{
    public function __construct(
        private readonly StockBatchRepository $batches,
        private readonly SurplusOfferRepository $offers,
        private readonly EventBus $events,
    ) {
    }

    /** @return array{near_expiry: int, expired: int, offers: int} */
    public function run(): array
    {
        $today = now();
        $limit = $today->copy()->addDays(ExpiryPolicy::NEAR_EXPIRY_DAYS)->toDateString();
        $result = ['near_expiry' => 0, 'expired' => 0, 'offers' => 0];

        foreach ($this->batches->findActiveExpiringBy($limit) as $batch) {
            $days = ExpiryPolicy::daysLeft($batch->expiry_date, $today);

            if ($days <= 0) {
                $batch->status = BatchStatus::EXPIRED;
                $this->batches->save($batch);
                $this->offers->closeFor($batch, 'EXPIRED');
                $result['expired']++;
                continue;
            }

            if ($batch->status === BatchStatus::AVAILABLE) {
                $batch->status = BatchStatus::NEAR_EXPIRY;
                $this->batches->save($batch);
                $result['near_expiry']++;
            }

            // Barnat e kontrolluara nuk ofrohen kurrë (S1).
            if (! $batch->medicine->is_controlled && ExpiryPolicy::isOfferable($batch->expiry_date, $today)
                && $this->offers->openFor($batch, $today->toDateTimeString())) {
                $result['offers']++;
                $this->events->publish(EventBus::BATCH_NEAR_EXPIRY, [
                    'batch_id' => $batch->id,
                    'medicine_id' => $batch->medicine_id,
                    'atc_code' => $batch->medicine->atc_code,
                    'days_left' => $days,
                ]);
            }
        }

        return $result;
    }
}
