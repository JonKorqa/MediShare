<?php

namespace App\Http\Controllers\Inventari;

use App\Application\Inventari\InventoryService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Shtresa e prezantimit: vetëm validon hyrjen dhe thërret InventoryService.
 */
class BatchController extends Controller
{
    public function __construct(private readonly InventoryService $inventory)
    {
    }

    public function index(int $pharmacyId): JsonResponse
    {
        return response()->json($this->inventory->stockOf($pharmacyId));
    }

    public function store(Request $request, int $pharmacyId): JsonResponse
    {
        $data = $request->validate([
            'atc_code' => 'required|string',
            'lot_number' => 'required|string|max:40',
            'quantity' => 'required|integer|min:1',
            'expiry_date' => 'required|date',
        ]);

        $batch = $this->inventory->registerBatch($pharmacyId, $data['atc_code'], $data['lot_number'], $data['quantity'], $data['expiry_date']);

        return response()->json($batch, 201);
    }

    public function nearExpiry(int $pharmacyId): JsonResponse
    {
        return response()->json($this->inventory->nearExpiryReport($pharmacyId));
    }
}
