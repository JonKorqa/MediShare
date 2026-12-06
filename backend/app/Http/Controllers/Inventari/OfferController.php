<?php

namespace App\Http\Controllers\Inventari;

use App\Application\Inventari\InventoryService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OfferController extends Controller
{
    public function __construct(private readonly InventoryService $inventory)
    {
    }

    /** GET /api/offers?atc_code=A10AE04&qty=5 */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['atc_code' => 'required|string', 'qty' => 'integer|min:1']);

        $offers = $this->inventory->findAvailableBatches($data['atc_code'], (int) ($data['qty'] ?? 1));

        return response()->json(array_map(fn ($o) => $o->toArray(), $offers));
    }
}
