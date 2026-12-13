<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * @var string
     */
    public const HOME = '/dashboard';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('login', function (Request $request) {
            $loginKey = Str::lower(trim((string) $request->input('login', '')));
            $key = $loginKey . '|' . $request->ip();

            return Limit::perMinute(10)->by($key)->response(function () {
                return back()
                    ->withErrors(['login' => 'Terlalu banyak percobaan masuk. Tunggu 1 menit lalu coba kembali.'])
                    ->withInput();
            });
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip())->response(function () {
                return back()
                    ->withErrors(['email' => 'Terlalu banyak percobaan pendaftaran dari jaringan ini. Tunggu sebentar lalu coba kembali.'])
                    ->withInput();
            });
        });

        RateLimiter::for('portal-uploads', function (Request $request) {
            return Limit::perMinute(25)->by('upload:' . ($request->user('web')?->id ?: $request->ip()))->response(function () {
                return back()->withErrors(['file' => 'Terlalu banyak unggahan dalam waktu singkat. Tunggu sebentar lalu coba lagi.']);
            });
        });

        RateLimiter::for('portal-writes', function (Request $request) {
            return Limit::perMinute(60)->by('write:' . ($request->user('web')?->id ?: $request->ip()));
        });

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }
}
