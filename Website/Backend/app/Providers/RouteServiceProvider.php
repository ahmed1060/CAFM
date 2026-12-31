<?php

namespace App\Providers;

use App\Http\Controllers\ApiDocsController;
use App\Http\Controllers\HealthController;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            $userId = $request->user()?->id;

            // Load testing bypass (comma-separated list of IPs, config/api.php).
            // Example: LOAD_TEST_IPS=1.2.3.4,5.6.7.8
            $loadTestIps = array_values(array_filter(array_map('trim', explode(',', (string) config('api.load_test_ips', '')))));
            if ($loadTestIps !== [] && in_array((string) $request->ip(), $loadTestIps, true)) {
                return Limit::none();
            }

            // Authenticated clients (mobile/dashboard) can be chatty (polling, dashboards, etc.).
            // Give them a higher budget while still rate-limiting per-user.
            // Onboarding pages with many buildings can easily exceed a low budget (N+1 floors fetches).
            if ($userId) {
                $perMinute = max(1, (int) config('api.rate_limit.per_minute', 1000));

                return Limit::perMinute($perMinute)->by('user:' . $userId);
            }

            // Guests (login/register) keep a tighter limit per IP.
            $guestPerMinute = max(1, (int) config('api.rate_limit.guest_per_minute', 60));

            return Limit::perMinute($guestPerMinute)->by('ip:' . $request->ip());
        });

        // SEC-14: the sign-in and password-reset routes get a tighter limit per IP,
        // on top of the per-account limits in AuthAttemptLimiter.
        RateLimiter::for('auth', function (Request $request) {
            return Limit::perMinute(20)->by('auth-ip:'.$request->ip());
        });

        $this->routes(function () {
            Route::middleware(['api', 'locale', 'app.version'])
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            // P1-37: health check for the deploy and uptime monitors. No middleware group, so no
            // session, cookies, licence key or rate limit.
            Route::get('health', HealthController::class)->name('health');

            // SEC-19: the API reference is no longer a public file; see config/api-docs.php.
            Route::get('api-docs', [ApiDocsController::class, 'index']);
            Route::get('api-docs/openapi.json', [ApiDocsController::class, 'spec']);

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }
}
