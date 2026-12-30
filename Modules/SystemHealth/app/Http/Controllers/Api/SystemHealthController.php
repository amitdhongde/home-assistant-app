<?php
namespace Modules\SystemHealth\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\SystemHealth\Services\SystemHealthService;

final class SystemHealthController extends Controller
{
    public function index(SystemHealthService $systemHealth): JsonResponse
    {
        return response()->json($systemHealth->latest());
    }

    public function show(string $target, SystemHealthService $systemHealth): JsonResponse
    {
        $healthTarget = $systemHealth->target($target);
        if ($healthTarget === null) {
            return response()->json(['message' => 'The requested health target was not found.'], 404);
        }
        return response()->json($healthTarget);
    }

    public function history(Request $request, SystemHealthService $systemHealth, string $target): JsonResponse
    {
        if (! $systemHealth->hasTarget($target)) {
            return response()->json(['message' => 'The requested health target was not found.'], 404);
        }

        $validated = $request->validate([
            'from' => ['sometimes', 'nullable', 'date'],
            'to' => ['sometimes', 'nullable', 'date', 'after_or_equal:from'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:500'],
        ]);

        $records = $systemHealth->history(
            $target,
            $validated['from'] ?? null,
            $validated['to'] ?? null,
            (int) ($validated['limit'] ?? 100),
        );

        return response()->json([
            'target' => $target,
            'count' => count($records),
            'retention_days' => (int) config('systemhealth.history_retention_days', 30),
            'data' => $records,
        ]);
    }
}
