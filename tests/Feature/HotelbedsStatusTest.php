<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HotelbedsStatusTest extends TestCase
{
    public function test_signed_test_request(): void
    {
        config(['services.hotelbeds' => ['key' => 'fake-key', 'secret' => 'fake-secret', 'url' => 'https://api.test.hotelbeds.com']]);
        Http::fakeSequence()->pushStatus(200)->pushStatus(401);
        $start = time();
        $this->artisan('hotelbeds:status')->assertSuccessful();
        Http::assertSent(function ($request) use ($start) {
            foreach (range($start, time()) as $timestamp) {
                if ($request->url() === 'https://api.test.hotelbeds.com/hotel-api/1.0/status'
                    && $request->hasHeader('Api-key', 'fake-key')
                    && $request->hasHeader('X-Signature', hash('sha256', 'fake-keyfake-secret'.$timestamp))) {
                    return true;
                }
            }

            return false;
        });
        $this->artisan('hotelbeds:status')->assertFailed();
    }
}
