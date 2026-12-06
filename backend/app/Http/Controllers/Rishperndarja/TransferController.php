<?php

namespace App\Http\Controllers\Rishperndarja;

use App\Application\Rishperndarja\RedistributionService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransferController extends Controller
{
    public function __construct(private readonly RedistributionService $redistribution)
    {
    }

    public function show(int $id): JsonResponse
    {
        return response()->json($this->redistribution->getTransfer($id));
    }

    public function assignCourier(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['courier_id' => 'required|integer']);

        return response()->json($this->redistribution->assignCourier($id, $data['courier_id']));
    }

    public function pickUp(int $id): JsonResponse
    {
        return response()->json($this->redistribution->pickUp($id));
    }

    public function deliver(int $id): JsonResponse
    {
        return response()->json($this->redistribution->deliver($id));
    }

    public function confirm(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['temperature_ok' => 'required|boolean']);

        return response()->json($this->redistribution->confirmDelivery($id, $data['temperature_ok']));
    }

    public function cancel(int $id): JsonResponse
    {
        return response()->json($this->redistribution->cancelTransfer($id));
    }
}
