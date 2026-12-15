<?php

namespace App\Providers;

use Illuminate\Http\Client\Events\ConnectionFailed;
use Illuminate\Http\Client\Events\ResponseReceived;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen([ResponseReceived::class, ConnectionFailed::class], function ($event) {
            $provider = match (parse_url($event->request->url(), PHP_URL_HOST)) {
                'ir.railcore.tech' => 'RailCore',
                'api.flightapi.io' => 'FlightAPI',
                'routes.googleapis.com' => 'Google Routes',
                'api.test.hotelbeds.com' => 'Hotelbeds',
                default => null,
            };
            if (!$provider) {
                return;
            }

            $response = $event->response ?? null;
            $empty = $provider === 'RailCore' && $response?->status() === 404
                && $response->json('error.code') === 'NO_TRAINS_FOUND';
            $limits = [];
            if ($response && $provider === 'RailCore') {
                foreach (['minute' => 'Remaining', 'day' => 'Day-Remaining'] as $period => $suffix) {
                    $value = $response->header('X-RailCore-RateLimit-'.$suffix);
                    if (is_numeric($value)) {
                        $limits[$period] = (int) $value;
                    }
                }
            }
            Cache::put('provider-health:'.$provider, [
                'ok' => $empty || $response?->successful(),
                'status' => $empty ? 'No trains' : ($response ? 'HTTP '.$response->status() : 'Connection failed'),
                'time' => now()->toISOString(), 'limits' => $limits,
            ], now()->addDay());
        });
    }
}
