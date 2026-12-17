<?php

namespace App\Providers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/dashboard';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     *
     * @return void
     */
    public function boot()
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }

    /**
     * Configure the rate limiters for the application.
     *
     * @return void
     */

    protected function configureRateLimiting()
    {
        // Stricter limiter for credential endpoints (login/register/password
        // reset/OAuth). Keyed by IP + email when an email is submitted, so
        // brute-forcing one account is throttled without locking out every
        // user behind the same office NAT address.
        RateLimiter::for('custom-throttle', function (Request $request) {
            $email = strtolower(trim((string) $request->input('email', '')));
            $key = $email !== '' ? $request->ip() . '|' . $email : $request->ip();

            return Limit::perMinutes(
                (int) env('THROTTLE_DECAY_MINUTES', 1),
                (int) env('THROTTLE_MAX_REQUESTS', 10)
            )->by($key)->response(function (Request $request, array $headers) {
                return response()->json([
                    'message' => 'Too many requests. Please try again later.',
                    'status' => 429,
                ], Response::HTTP_TOO_MANY_REQUESTS, $headers);
            });
        });

        // General API limiter (applies to every /api/* route via the `api`
        // middleware group). A single app page load fires several requests
        // (profile, policies, notifications, departments), so this must be
        // far above the per-page count: 120/min per authenticated user, or
        // per IP for unauthenticated calls.
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute((int) env('API_THROTTLE_MAX_REQUESTS', 120))
                ->by($request->user()?->id ?: $request->ip())
                ->response(function (Request $request, array $headers) {
                    return response()->json([
                        'message' => 'Too many requests. Please slow down.',
                        'message2' => 'Too many requests. Please try again later.',
                        'status' => 429,
                    ], Response::HTTP_TOO_MANY_REQUESTS, $headers);
                });
        });
    }
}
