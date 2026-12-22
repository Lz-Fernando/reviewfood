<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class HealthCheckController extends Controller
{
    /**
     * Endpoint autenticado por X-Health-Token para monitoramento e keep-alive do Supabase (Seção 12.2).
     */
    public function database(Request $request): JsonResponse
    {
        $expectedToken = (string) config('services.health_check.token', '');

        if ($expectedToken === '') {
            abort(404);
        }

        $providedToken = (string) $request->header('X-Health-Token', '');

        if ($providedToken === '' || ! hash_equals($expectedToken, $providedToken)) {
            return response()->json([
                'status' => 'unauthorized',
            ], 401);
        }

        try {
            DB::selectOne('SELECT 1 AS ok');

            return response()->json([
                'status' => 'ok',
                'database' => 'connected',
                'timestamp' => now()->toIso8601String(),
            ]);
        } catch (Throwable $exception) {
            Log::error('Database health check failed.', [
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'status' => 'degraded',
                'database' => 'unreachable',
            ], 503);
        }
    }
}
