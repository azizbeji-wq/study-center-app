<?php

namespace App\Http\Controllers\Api\Dev;

use App\Http\Controllers\Controller;
use App\Services\IntegrityChecks\IntegrityCheckService;
use Illuminate\Http\JsonResponse;

class DevIntegrityController extends Controller
{
    public function __construct(private readonly IntegrityCheckService $service)
    {
    }

    public function index(): JsonResponse
    {
        return response()->json([
            'read_only' => true,
            'notice' => 'Lecture seule — aucune donnée n\'est modifiée.',
            'checks' => $this->service->summary(),
            'checked_at' => now()->toISOString(),
        ]);
    }

    public function show(string $checkId): JsonResponse
    {
        $detail = $this->service->detail($checkId, 50);

        if ($detail === null) {
            return response()->json([
                'message' => 'Contrôle d\'intégrité introuvable.',
            ], 404);
        }

        return response()->json($detail);
    }
}
