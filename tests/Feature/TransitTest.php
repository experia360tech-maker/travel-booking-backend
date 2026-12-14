<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TransitTest extends TestCase
{
    use RefreshDatabase;

    public function test_transit_search(): void
    {
        Http::preventStrayRequests();
        $path = '/api/v1/transit/search';
        $date = now('Asia/Kolkata')->addWeek()->toDateString();
        $input = ['origin' => 'delhi', 'destination' => 'jaipur', 'mode' => 'train', 'departure_date' => $date, 'departure_time' => '08:00'];
        $this->postJson($path, $input)->assertUnauthorized();
        User::factory()->create(['api_token_hash' => hash('sha256', 'demo'), 'api_token_expires_at' => now()->addDay()]);
        $this->withToken('demo');
        $this->getJson('/api/v1/transit/cities')->assertJsonPath('cities.0', 'delhi');
        config(['services.google_routes.key' => null]);
        $this->postJson($path, ['origin' => 'dubai'] + $input)->assertUnprocessable();
        $this->postJson($path, $input)->assertStatus(503);
        Http::assertNothingSent();
    }

    public function test_provider(): void
    {
        Http::preventStrayRequests();
        $path = '/api/v1/transit/search';
        $date = now('Asia/Kolkata')->addWeek()->toDateString();
        $input = ['origin' => 'delhi', 'destination' => 'jaipur', 'mode' => 'train', 'departure_date' => $date, 'departure_time' => '08:00'];
        User::factory()->create(['api_token_hash' => hash('sha256', 'demo'), 'api_token_expires_at' => now()->addDay()]);
        $this->withToken('demo');
        config(['services.google_routes.key' => 'fake']);
        $step = fn ($type) => ['travelMode' => 'TRANSIT', 'transitDetails' => [
            'transitLine' => ['vehicle' => ['type' => $type], 'name' => $type],
            'stopDetails' => ['departureTime' => $date.'T03:00:00Z', 'arrivalTime' => $date.'T08:00:00Z'],
        ]];
        $route = fn (...$steps) => ['legs' => [['steps' => $steps]]];
        $response = ['routes' => [$route(['travelMode' => 'WALK'], $step('LONG_DISTANCE_TRAIN')), $route($step('BUS')), $route($step('BUS'), $step('RAIL'))]];
        Http::fakeSequence()->push($response)->push($response)->push(['error' => 'secret'], 403)->push('{}');
        foreach (['train' => 'LONG_DISTANCE_TRAIN', 'bus' => 'BUS'] as $mode => $line) {
            $this->postJson($path, ['mode' => $mode] + $input)->assertOk()->assertJsonCount(1, 'journeys')->assertJsonPath('journeys.0.segments.0.line', $line)->assertJsonPath('bookable', false);
        }
        Http::assertSent(fn ($r) => $r['departureTime'] === $date.'T02:30:00+00:00' && $r['transitPreferences']['allowedTravelModes'] === ['TRAIN'] && $r->hasHeader('X-Goog-Api-Key', 'fake'));
        $this->postJson($path, $input)->assertStatus(502)->assertDontSee('secret');
        $this->postJson($path, $input)->assertJsonCount(0,'journeys');
    }
}
