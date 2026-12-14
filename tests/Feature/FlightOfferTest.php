<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FlightOfferTest extends TestCase
{
    use RefreshDatabase;

    private const PATH = '/api/v1/flights/offers';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['services.flightapi.key' => 'fake-key']);
        User::factory()->create(['api_token_hash' => hash('sha256', 'account'), 'api_token_expires_at' => now()->addDay()]);
    }

    private function searchData(): array
    {
        return ['origin' => 'DEL', 'destination' => 'DXB', 'adults' => 2, 'departure_date' => now()->addWeek()->toDateString()];
    }

    public function test_validation_before_using_credits(): void
    {
        $body = $this->searchData();
        $this->postJson(self::PATH, $body)->assertUnauthorized();
        $this->withToken('account');
        $this->postJson(self::PATH, ['origin' => 'Delhi'] + $body)->assertUnprocessable();
        config(['services.flightapi.key' => null]);
        $this->postJson(self::PATH, $body)->assertStatus(503);
        Http::assertNothingSent();
    }

    public function test_search_and_cache(): void
    {
        $body = $this->searchData();
        Http::fakeSequence()->push([
            'itineraries' => [['leg_ids' => ['leg1'], 'pricing_options' => [['price' => ['amount' => 21500]], ['price' => ['amount' => 18000]]]]],
            'legs' => [['id' => 'leg1', 'departure' => '10:00', 'arrival' => '12:00', 'marketing_carrier_ids' => [-10], 'stop_count' => 0]],
            'carriers' => [['id' => -10, 'name' => 'Example Air']],
        ])->push(['itineraries' => []]);
        $this->withToken('account');
        for ($i = 0; $i < 2; $i++) {
            $this->postJson(self::PATH, $body)->assertOk()->assertJsonPath('offers.0.amount', 18000)
                ->assertJsonPath('offers.0.airlines.0', 'Example Air')->assertJsonPath('bookable', false);
        }
        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => $r->method() === 'GET' && $r->url() === 'https://api.flightapi.io/onewaytrip/fake-key/DEL/DXB/'.$body['departure_date'].'/2/0/0/Economy/INR');
        $this->travel(11)->minutes();
        $this->postJson(self::PATH, $body)->assertJsonCount(0, 'offers');
    }

    public function test_errors_are_sanitized_and_not_cached(): void
    {
        Http::fakeSequence()->push(['error' => 'fake-key'], 401)->push(['error' => 'fake-key'])->pushStatus(429);
        $this->withToken('account');
        foreach ([502, 502, 429] as $status) {
            $this->postJson(self::PATH, $this->searchData())->assertStatus($status)->assertDontSee('fake-key');
        }
    }
}
