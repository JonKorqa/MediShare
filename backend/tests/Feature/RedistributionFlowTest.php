<?php

namespace Tests\Feature;

use App\Application\Inventari\InventoryService;
use App\Domain\Inventari\Exceptions\InsufficientStockException;
use App\Models\StockBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RedistributionFlowTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_full_flow_request_match_transfer_confirm(): void
    {
        // Barnatorja Dardania (2) kërkon insulinë
        $res = $this->postJson('/api/requests', ['pharmacy_id' => 2, 'atc_code' => 'A10AE04', 'quantity' => 5])
            ->assertCreated()
            ->assertJsonPath('request.status', 'MATCHED');

        // NearestExpiryFirst: seria që skadon për 30 ditë del e para
        $this->assertSame('Barnatorja Fushë Kosovë', $res->json('matches.0.pharmacy'));
        $transferId = $res->json('transfer.id');

        // Insulina kërkon zinxhir të ftohtë: korrieri pa cold box refuzohet
        $this->postJson("/api/transfers/{$transferId}/courier", ['courier_id' => 2])->assertStatus(422);
        $this->postJson("/api/transfers/{$transferId}/courier", ['courier_id' => 1])->assertOk();

        $this->postJson("/api/transfers/{$transferId}/pick-up")->assertJsonPath('status', 'IN_TRANSIT');
        $this->postJson("/api/transfers/{$transferId}/deliver")->assertJsonPath('status', 'DELIVERED');
        $this->postJson("/api/transfers/{$transferId}/confirm", ['temperature_ok' => true])->assertJsonPath('status', 'CONFIRMED');

        $this->getJson("/api/requests/{$res->json('request.id')}")->assertJsonPath('status', 'FULFILLED');
        $this->assertSame(1, StockBatch::where('lot_number', 'LNT-24B07')->value('quantity'));
    }

    public function test_r2_temperature_breach_rejects_and_releases_stock(): void
    {
        $res = $this->postJson('/api/requests', ['pharmacy_id' => 2, 'atc_code' => 'A10AE04', 'quantity' => 5]);
        $id = $res->json('transfer.id');

        $this->postJson("/api/transfers/{$id}/courier", ['courier_id' => 1]);
        $this->postJson("/api/transfers/{$id}/pick-up");
        $this->postJson("/api/transfers/{$id}/deliver");
        $this->postJson("/api/transfers/{$id}/confirm", ['temperature_ok' => false])->assertJsonPath('status', 'REJECTED');

        $batch = StockBatch::where('lot_number', 'LNT-24B07')->first();
        $this->assertSame(6, $batch->quantity);
        $this->assertSame(0, $batch->reserved_qty);
        $this->getJson("/api/requests/{$res->json('request.id')}")->assertJsonPath('status', 'OPEN');
    }

    public function test_r1_cannot_reserve_more_than_free_stock(): void
    {
        $inventory = app(InventoryService::class);
        $batchId = StockBatch::where('lot_number', 'LNT-24A11')->value('id'); // 12 copë

        $inventory->reserve($batchId, 8);

        $this->expectException(InsufficientStockException::class);
        $inventory->reserve($batchId, 8);
    }

    public function test_s1_controlled_medicines_are_never_offered(): void
    {
        $this->getJson('/api/offers?atc_code=N02AX02&qty=1')->assertOk()->assertExactJson([]);
    }

    public function test_illegal_transfer_transition_is_refused(): void
    {
        $id = $this->postJson('/api/requests', ['pharmacy_id' => 2, 'atc_code' => 'A10AE04', 'quantity' => 2])->json('transfer.id');

        $this->postJson("/api/transfers/{$id}/confirm", ['temperature_ok' => true])->assertStatus(422);
    }

    public function test_request_stays_open_when_no_offer_exists(): void
    {
        // Paracetamol e ka vetëm Dardania (100 copë). Qendra i rezervon të gjitha (mbulim i pjesshëm).
        $this->postJson('/api/requests', ['pharmacy_id' => 1, 'atc_code' => 'N02BE01', 'quantity' => 500])
            ->assertJsonPath('transfer.quantity', 100);
        // Dardania nuk mund ta marrë nga vetja dhe nuk ka barnatore tjetër me stok -> kërkesa mbetet OPEN
        $this->postJson('/api/requests', ['pharmacy_id' => 2, 'atc_code' => 'N02BE01', 'quantity' => 5])
            ->assertJsonPath('request.status', 'OPEN')
            ->assertJsonPath('matches', []);
    }
}
