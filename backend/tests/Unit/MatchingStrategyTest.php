<?php

namespace Tests\Unit;

use App\Domain\Inventari\BatchOfferDTO;
use App\Domain\Rishperndarja\Matching\MatchingStrategyFactory;
use App\Domain\Rishperndarja\Matching\NearestExpiryFirst;
use App\Domain\Rishperndarja\Matching\ShortestDistance;
use App\Domain\Rishperndarja\TransferStateMachine;
use App\Domain\Rishperndarja\TransferStatus;
use App\Domain\Rishperndarja\Urgency;
use PHPUnit\Framework\TestCase;

class MatchingStrategyTest extends TestCase
{
    private function offer(int $id, float $lat, float $lng, int $days): BatchOfferDTO
    {
        return new BatchOfferDTO($id, $id, "B{$id}", $lat, $lng, 10, '2027-01-01', $days, false);
    }

    public function test_strategies_rank_differently(): void
    {
        $near = $this->offer(1, 42.66, 21.16, 80);  // afër, skadon vonë
        $far = $this->offer(2, 42.80, 21.20, 20);   // larg, skadon shpejt

        $this->assertSame(2, (new NearestExpiryFirst())->rank(5, 42.66, 21.16, [$near, $far])[0]->offer->batchId);
        $this->assertSame(1, (new ShortestDistance())->rank(5, 42.66, 21.16, [$near, $far])[0]->offer->batchId);
    }

    public function test_factory_uses_shortest_distance_for_critical(): void
    {
        $this->assertInstanceOf(ShortestDistance::class, (new MatchingStrategyFactory())->for(Urgency::CRITICAL));
        $this->assertInstanceOf(NearestExpiryFirst::class, (new MatchingStrategyFactory())->for(Urgency::NORMAL));
    }

    public function test_state_machine(): void
    {
        $sm = new TransferStateMachine();
        $this->assertTrue($sm->canMove(TransferStatus::PLANNED, TransferStatus::IN_TRANSIT));
        $this->assertFalse($sm->canMove(TransferStatus::PLANNED, TransferStatus::CONFIRMED));
    }
}
