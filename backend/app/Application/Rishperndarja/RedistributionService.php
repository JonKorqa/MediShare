<?php

namespace App\Application\Rishperndarja;

use App\Application\Common\EventBus;
use App\Application\Inventari\InventoryService;
use App\Domain\Inventari\Exceptions\InsufficientStockException;
use App\Domain\Rishperndarja\Exceptions\CourierNotAllowedException;
use App\Domain\Rishperndarja\Matching\MatchingStrategyFactory;
use App\Domain\Rishperndarja\RequestStatus;
use App\Domain\Rishperndarja\TransferStateMachine;
use App\Domain\Rishperndarja\TransferStatus;
use App\Domain\Rishperndarja\Urgency;
use App\Infrastructure\Inventari\MedicineRepository;
use App\Infrastructure\Inventari\PharmacyRepository;
use App\Infrastructure\Rishperndarja\CourierRepository;
use App\Infrastructure\Rishperndarja\MatchRepository;
use App\Infrastructure\Rishperndarja\ShortageRequestRepository;
use App\Infrastructure\Rishperndarja\TransferRepository;
use App\Models\ShortageRequest;
use App\Models\Transfer;
use Illuminate\Support\Facades\DB;

/**
 * Ndërfaqja e ofruar e modulit Rishpërndarja.
 * Shërbimi i kërkuar: InventoryService (Moduli 1).
 */
class RedistributionService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly ShortageRequestRepository $requests,
        private readonly MatchRepository $matches,
        private readonly TransferRepository $transfers,
        private readonly CourierRepository $couriers,
        private readonly PharmacyRepository $pharmacies,
        private readonly MedicineRepository $medicines,
        private readonly MatchingStrategyFactory $strategies,
        private readonly TransferStateMachine $stateMachine,
        private readonly EventBus $events,
    ) {
    }

    /**
     * Sekuenca nga SAD, Figura 4: ruaj kërkesën -> merr ofertat nga Inventari -> rendit -> rezervo më të mirën.
     * Para: barnatorja aktive, qty > 0.
     * Pas: kërkesa OPEN (asnjë ofertë) ose MATCHED me transfer PLANNED.
     */
    public function createShortageRequest(int $pharmacyId, string $atcCode, int $qty, Urgency $urgency, ?string $neededBy = null): array
    {
        $pharmacy = $this->pharmacies->findActive($pharmacyId);
        $medicine = $this->medicines->findByAtc($atcCode);

        $request = $this->requests->save(new ShortageRequest([
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
            'requested_qty' => $qty,
            'urgency' => $urgency,
            'needed_by' => $neededBy,
            'status' => RequestStatus::OPEN,
        ]));

        $proposals = $this->findMatches($request->id);
        $transfer = null;

        // Provon propozimet me radhë; nëse dikush tjetër e rezervoi serinë ndërkohë, kalon te tjetri (R1).
        foreach ($proposals as $proposal) {
            try {
                $transfer = $this->acceptMatch($proposal['id']);
                break;
            } catch (InsufficientStockException) {
                continue;
            }
        }

        return [
            'request' => $this->requestToArray($this->requests->find($request->id)),
            'matches' => $proposals,
            'transfer' => $transfer,
        ];
    }

    /** Merr ofertat nga Inventari, i rendit me strategjinë dhe i ruan si MatchProposal. */
    public function findMatches(int $requestId): array
    {
        $request = $this->requests->find($requestId);
        $strategy = $this->strategies->for($request->urgency);

        $offers = $this->inventory->findAvailableBatches(
            $request->medicine->atc_code,
            $request->requested_qty,
            $request->pharmacy_id,
        );

        $ranked = $strategy->rank($request->requested_qty, $request->pharmacy->latitude, $request->pharmacy->longitude, $offers);

        return array_map(function ($r) use ($request, $strategy) {
            $m = $this->matches->saveRanked($request->id, $r, $strategy->name());

            return [
                'id' => $m->id,
                'pharmacy' => $r->offer->pharmacyName,
                'batch_id' => $r->offer->batchId,
                'proposed_qty' => $r->proposedQty,
                'distance_km' => $r->distanceKm,
                'days_to_expiry' => $r->offer->daysToExpiry,
                'score' => $r->score,
                'strategy' => $strategy->name(),
            ];
        }, $ranked);
    }

    /**
     * Para: kërkesa OPEN.
     * Pas: rezervim në Inventar, Transfer PLANNED, kërkesa MATCHED.
     */
    public function acceptMatch(int $matchId): array
    {
        return DB::transaction(function () use ($matchId) {
            $match = $this->matches->find($matchId);
            $request = $match->request;

            if ($request->status !== RequestStatus::OPEN) {
                throw new \DomainException('Kërkesa nuk është më e hapur.');
            }

            $reservationId = $this->inventory->reserve($match->stock_batch_id, $match->proposed_qty);
            $transfer = $this->transfers->createPlanned($match->id, $reservationId, $match->proposed_qty);
            $this->requests->updateStatus($request, RequestStatus::MATCHED);

            return $this->transferToArray($transfer->fresh(['match.request.medicine', 'courier']));
        });
    }

    /** Para: Transfer PLANNED; për barna me zinxhir të ftohtë korrieri duhet të ketë cold box. */
    public function assignCourier(int $transferId, int $courierId): array
    {
        $transfer = $this->transfers->find($transferId);
        $courier = $this->couriers->find($courierId);

        if ($transfer->status !== TransferStatus::PLANNED) {
            throw new \DomainException('Korrieri caktohet vetëm kur transferi është PLANNED.');
        }
        if ($transfer->match->request->medicine->requires_cold_chain && ! $courier->has_cold_box) {
            throw new CourierNotAllowedException('Ky bar kërkon 2–8 °C; korrieri nuk ka cold box.');
        }

        $transfer->courier_id = $courier->id;

        return $this->transferToArray($this->transfers->save($transfer)->load('courier'));
    }

    public function pickUp(int $transferId): array
    {
        $transfer = $this->transfers->find($transferId);
        if (! $transfer->courier_id) {
            throw new \DomainException('Transferi nuk ka korrier.');
        }
        $this->move($transfer, TransferStatus::IN_TRANSIT);
        $transfer->dispatched_at = now();

        return $this->transferToArray($this->transfers->save($transfer));
    }

    public function deliver(int $transferId): array
    {
        $transfer = $this->transfers->find($transferId);
        $this->move($transfer, TransferStatus::DELIVERED);
        $transfer->received_at = now();

        return $this->transferToArray($this->transfers->save($transfer));
    }

    /**
     * Para: Transfer DELIVERED.
     * Pas: temperatureOk -> CONFIRMED, stoku zbritet, kërkesa FULFILLED;
     *      përndryshe -> REJECTED, rezervimi lirohet, kërkesa kthehet OPEN (R2).
     */
    public function confirmDelivery(int $transferId, bool $temperatureOk): array
    {
        return DB::transaction(function () use ($transferId, $temperatureOk) {
            $transfer = $this->transfers->find($transferId);
            $request = $transfer->match->request;
            $transfer->temperature_ok = $temperatureOk;

            if ($temperatureOk) {
                $this->move($transfer, TransferStatus::CONFIRMED);
                $this->inventory->confirmTransfer($transfer->reservation_id);
                $this->requests->updateStatus($request, RequestStatus::FULFILLED);
                $this->events->publish(EventBus::TRANSFER_CONFIRMED, ['transfer_id' => $transfer->id]);
            } else {
                $this->move($transfer, TransferStatus::REJECTED);
                $this->inventory->release($transfer->reservation_id);
                $this->requests->updateStatus($request, RequestStatus::OPEN);
            }

            return $this->transferToArray($this->transfers->save($transfer));
        });
    }

    public function cancelTransfer(int $transferId): array
    {
        return DB::transaction(function () use ($transferId) {
            $transfer = $this->transfers->find($transferId);
            $this->move($transfer, TransferStatus::CANCELLED);
            $this->inventory->release($transfer->reservation_id);
            $this->requests->updateStatus($transfer->match->request, RequestStatus::OPEN);

            return $this->transferToArray($this->transfers->save($transfer));
        });
    }

    /**
     * Observer: thirret nga EventBus kur Inventari publikon BATCH_NEAR_EXPIRY.
     * Për çdo kërkesë OPEN të atij bari provon përsëri përputhjen.
     */
    public function onBatchNearExpiry(array $payload): void
    {
        foreach ($this->requests->openForMedicine($payload['medicine_id']) as $request) {
            foreach ($this->findMatches($request->id) as $proposal) {
                try {
                    $this->acceptMatch($proposal['id']);
                    break;
                } catch (InsufficientStockException) {
                    continue;
                }
            }
        }
    }

    public function getRequest(int $id): array
    {
        return $this->requestToArray($this->requests->find($id));
    }

    public function getTransfer(int $id): array
    {
        return $this->transferToArray($this->transfers->find($id));
    }

    private function move(Transfer $transfer, TransferStatus $to): void
    {
        $this->stateMachine->assertCanMove($transfer->status, $to);
        $transfer->status = $to;
    }

    private function requestToArray(ShortageRequest $r): array
    {
        return [
            'id' => $r->id,
            'pharmacy' => $r->pharmacy->name,
            'medicine' => $r->medicine->name,
            'requested_qty' => $r->requested_qty,
            'urgency' => $r->urgency->value,
            'status' => $r->status->value,
        ];
    }

    private function transferToArray(Transfer $t): array
    {
        return [
            'id' => $t->id,
            'match_id' => $t->match_proposal_id,
            'quantity' => $t->quantity,
            'status' => $t->status->value,
            'courier' => $t->courier?->full_name,
            'temperature_ok' => $t->temperature_ok,
        ];
    }
}
