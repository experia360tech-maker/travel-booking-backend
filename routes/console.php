<?php

use App\Models\User;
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

Artisan::command('admin:access {email} {--revoke} {--create : Create a new administrator} {--generate : Display a generated password once in your private terminal}', function () {
    if ($this->option('generate') && ! $this->option('create')) {
        $this->error('--generate requires --create.');

        return 1;
    }
    $email = strtolower(trim($this->argument('email')));
    $user = User::where('email', $email)->first();
    if ($this->option('create')) {
        if ($user || $this->option('revoke') || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Use --create with a new, valid email address and without --revoke.');

            return 1;
        }
        if ($this->option('generate')) {
            $password = bin2hex(random_bytes(16));
        } else {
            $this->line('Type 12–72 ASCII characters and press Enter. Input stays invisible.');
            for ($attempt = 1; $attempt <= 3; $attempt++) {
                $password = $this->secret('New admin password', false);
                if ($password === null || $password === '') {
                    $this->error('No password received. Wait for the prompt before typing.');
                } elseif (strlen($password) < 12) {
                    $this->error('Password too short. Use at least 12 characters.');
                } elseif (strlen($password) > 72) {
                    $this->error('Password too long. Maximum 72 bytes.');
                } else {
                    break;
                }
            }
            if ($attempt > 3) {
                return 1;
            }
            if ($password !== $this->secret('Confirm password', false)) {
                $this->error('Passwords do not match.');

                return 1;
            }
        }
        $user = new User(['name' => 'Administrator', 'email' => $email, 'password' => $password]);
    }
    if (! $user) {
        $this->error('Account missing. Run php artisan admin:access '.$email.' --create to set a password.');

        return 1;
    }
    $user->is_admin = ! $this->option('revoke');
    $user->save();
    if ($this->option('create') && $this->option('generate')) {
        $this->line('Save this password privately. It will only be displayed once.');
        $this->line($password);
    }
    $this->info($user->is_admin ? 'Admin access granted. Sign in at /admin.' : 'Admin access revoked.');
})->purpose('Grant or revoke dashboard access for a registered account');
