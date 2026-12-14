<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('hotelbeds:status', function () {
    $key = trim((string) config('services.hotelbeds.key'));
    $secret = trim((string) config('services.hotelbeds.secret'));
    $base = rtrim((string) config('services.hotelbeds.url'), '/');
    if ($base !== 'https://api.test.hotelbeds.com' || $key === '' || $secret === '') {
        $this->error('Set HOTELBEDS_API_KEY and HOTELBEDS_API_SECRET for the Hotelbeds test environment.');

        return 1;
    }

    try {
        $response = Http::acceptJson()->withoutRedirecting()->timeout(15)
            ->withHeaders([
                'Api-key' => $key,
                'X-Signature' => hash('sha256', $key.$secret.time()),
            ])->get($base.'/hotel-api/1.0/status');
    } catch (ConnectionException) {
        $this->error('Cannot connect to Hotelbeds.');

        return 1;
    }

    $this->line('Hotelbeds test HTTP '.$response->status());
    if ($response->successful()) {
        $this->info('Hotelbeds accepted the status request.');

        return 0;
    }
    if ($response->status() === 401) {
        $this->error(match ($response->json('error')) {
            'Request signature verification failed' => 'Hotelbeds rejected the signature. Verify the key and secret belong to the same Hotels TEST application.',
            'Access to this API has been disallowed' => 'Hotelbeds denied API access. Check the Hotels TEST subscription.',
            default => 'Hotelbeds rejected authentication. Check the Hotels TEST application and credentials.',
        });
        if ($response->header('Date')) {
            $this->line('Server date: '.$response->header('Date'));
        }
        if (strtotime($response->header('Date'))) {
            $this->line('Clock difference in seconds: '.abs(time() - strtotime($response->header('Date'))));
        }
    }

    return 1;
})->purpose('Check Hotelbeds test credentials without creating a booking');
