<?php

namespace Modules\SystemHealth\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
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
            return response()->json([
                'message' => 'The requested health target was not found.',
            ], 404);
        }

        return response()->json($healthTarget);
    }
}
