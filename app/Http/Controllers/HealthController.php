<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class HealthController extends Controller
{
    public function __invoke()
    {
        $mulai = microtime(true);

        try {
            DB::select('select 1');
            $database = 'ok';
        } catch (\Throwable $e) {
            report($e);
            $database = 'gagal';
        }

        $ok = $database === 'ok';

        return response()
            ->json([
                'status'     => $ok ? 'ok' : 'gagal',
                'database'   => $database,
                'driver'     => DB::getDriverName(),
                'latensi_ms' => round((microtime(true) - $mulai) * 1000, 1),
                'waktu'      => now()->toIso8601String(),
            ], $ok ? 200 : 503)
            ->header('Cache-Control', 'no-store');
    }
}