<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\EarningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OwnerEarningController extends Controller
{
    public function __construct(private EarningService $earnings) {}

    // GET /owner/earnings?from=2026-12-01&to=2026-12-31
    public function index(Request $request): JsonResponse
    {
        $range = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to'   => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $from = $range['from'] ?? null;
        $to   = $range['to'] ?? null;
        $user = $request->user();

        $list = $this->earnings->list($user, $from, $to)->through(fn ($e) => [
            'id'         => $e->id,
            'booking_id' => $e->booking_id,
            'field'      => $e->booking?->field?->name,
            'gross'      => $e->gross,
            'commission' => $e->commission,
            'net'        => $e->net,
            'status'     => $e->status,
            'created_at' => $e->created_at->toIso8601String(),
        ]);

        return response()->json([
            'summary'  => $this->earnings->summary($user, $from, $to),   // كله بالقروش
            'earnings' => $list,
        ]);
    }
}
