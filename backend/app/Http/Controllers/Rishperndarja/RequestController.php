<?php

namespace App\Http\Controllers\Rishperndarja;

use App\Application\Rishperndarja\RedistributionService;
use App\Domain\Rishperndarja\Urgency;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RequestController extends Controller
{
    public function __construct(private readonly RedistributionService $redistribution)
    {
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pharmacy_id' => 'required|integer',
            'atc_code' => 'required|string',
            'quantity' => 'required|integer|min:1',
            'urgency' => ['nullable', Rule::enum(Urgency::class)],
            'needed_by' => 'nullable|date',
        ]);

        $result = $this->redistribution->createShortageRequest(
            $data['pharmacy_id'],
            $data['atc_code'],
            $data['quantity'],
            Urgency::from($data['urgency'] ?? 'NORMAL'),
            $data['needed_by'] ?? null,
        );

        return response()->json($result, 201);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json($this->redistribution->getRequest($id));
    }

    public function acceptMatch(int $matchId): JsonResponse
    {
        return response()->json($this->redistribution->acceptMatch($matchId), 201);
    }
}
