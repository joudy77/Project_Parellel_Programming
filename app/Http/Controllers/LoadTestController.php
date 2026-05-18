<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class LoadTestController extends Controller
{
    public function healthCheck()
    {
        return response()->json([
            'status' => 'ok',
            'server' => gethostname(),
            'port' => request()->getPort(),
            'timestamp' => now()->toIso8601String(),
            'memory_usage' => round(memory_get_usage(true) / 1024 / 1024, 2) . ' MB',
        ]);
    }

    public function heavyOperation(Request $request)
    {
        $startTime = microtime(true);

        $iterations = $request->get('iterations', 1000000);
        $result = 0;

        for ($i = 0; $i < $iterations; $i++) {
            $result += sqrt($i);
        }

        $duration = (microtime(true) - $startTime) * 1000;

        return response()->json([
            'status' => 'completed',
            'server' => gethostname(),
            'port' => request()->getPort(),
            'duration_ms' => round($duration, 2),
            'iterations' => $iterations,
        ]);
    }
}