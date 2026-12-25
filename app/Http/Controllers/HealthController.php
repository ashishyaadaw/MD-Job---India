<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Readiness probe: database + private storage. No internals in the response. */
class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = ['database' => false, 'storage' => false];

        try {
            DB::select('select 1');
            $checks['database'] = true;
        } catch (Throwable $e) {
            Log::error('health.database_unavailable', ['error' => class_basename($e)]);
        }

        try {
            $disk = Storage::disk('local');
            $disk->put('.health', (string) time());
            $checks['storage'] = $disk->exists('.health');
        } catch (Throwable $e) {
            Log::error('health.storage_unavailable', ['error' => class_basename($e)]);
        }

        $ok = ! in_array(false, $checks, true);

        return response()->json(['status' => $ok ? 'ok' : 'unavailable', 'checks' => $checks], $ok ? 200 : 503)
            ->header('Cache-Control', 'no-store');
    }
}
