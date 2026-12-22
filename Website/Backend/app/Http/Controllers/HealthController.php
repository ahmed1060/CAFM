<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Laravel\Horizon\Contracts\MasterSupervisorRepository;
use Throwable;

/**
 * P1-37 (plan 1.I, observability): GET /health for the deploy check and uptime monitors.
 *
 * 200 when the database, the cache, storage and (when the queue uses redis) Redis all work;
 * 503 when any of them fails. Horizon is reported as running or inactive but does not change
 * the status code, because the deploy restarts it and it comes back a few seconds later.
 * The body names each check and its result only: no error messages, hosts or versions.
 * No sign-in, no session and no cookies.
 */
class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->check('database', function () {
                DB::select('select 1');
            }),
            'cache' => $this->check('cache', function () {
                $key = 'health:' . Str::random(12);
                Cache::put($key, 'ok', 10);
                $ok = Cache::get($key) === 'ok';
                Cache::forget($key);
                if (! $ok) {
                    throw new \RuntimeException('Cache read back a different value.');
                }
            }),
            'storage' => $this->check('storage', function () {
                foreach ([storage_path('app'), storage_path('framework/cache'), storage_path('logs')] as $dir) {
                    if (! is_dir($dir) || ! is_writable($dir)) {
                        throw new \RuntimeException('A storage folder is not writable.');
                    }
                }
            }),
        ];

        if ($this->queueUsesRedis()) {
            $checks['redis'] = $this->check('redis', function () {
                Redis::connection()->ping();
            });
        }

        $healthy = ! in_array('fail', $checks, true);
        $horizon = $this->horizonStatus();
        if ($horizon !== null) {
            $checks['horizon'] = $horizon;
        }

        return response()->json([
            'status' => $healthy ? ($horizon === 'inactive' ? 'degraded' : 'ok') : 'fail',
            'checks' => $checks,
        ], $healthy ? 200 : 503)->header('Cache-Control', 'no-store');
    }

    private function check(string $name, callable $probe): string
    {
        try {
            $probe();

            return 'ok';
        } catch (Throwable $e) {
            Log::warning('health.check_failed', ['check' => $name, 'exception' => $e::class]);

            return 'fail';
        }
    }

    private function queueUsesRedis(): bool
    {
        $default = (string) config('queue.default');

        return config("queue.connections.{$default}.driver") === 'redis';
    }

    /** running, paused or inactive; null when the queue does not use redis (no Horizon). */
    private function horizonStatus(): ?string
    {
        if (! $this->queueUsesRedis()) {
            return null;
        }

        try {
            $masters = app(MasterSupervisorRepository::class)->all();
        } catch (Throwable) {
            return 'inactive';
        }

        if ($masters === []) {
            return 'inactive';
        }

        return collect($masters)->every(fn ($master) => $master->status === 'paused') ? 'paused' : 'running';
    }
}
