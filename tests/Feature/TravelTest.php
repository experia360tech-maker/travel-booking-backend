<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TravelTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_scope(): void
    {
        $this->seed();
        $url = '/api/v1/trips?departure_date='.now('Asia/Kolkata')->addDay()->toDateString();
        $this->getJson($url)->assertOk()->assertJsonCount(14, 'trips');
        foreach (['train', 'bus'] as $mode) {
            $this->getJson($url.'&destination=dubai&mode='.$mode)->assertJsonCount(0, 'trips');
        }
        $this->getJson($url.'&origin=Dubai&mode=flight')->assertJsonCount(1, 'trips');
        $this->getJson($url.'&mode=car')->assertUnprocessable();
    }

    private function account(string $email): string
    {
        $credentials = ['email' => $email, 'password' => 'DemoPass1234'];
        $this->postJson('/api/v1/register', $credentials + ['name' => 'Test', 'password_confirmation' => 'DemoPass1234'])->assertCreated()->assertJsonMissingPath('user.password');
        $this->postJson('/api/v1/login', ['password' => 'incorrect'] + $credentials)->assertUnauthorized();

        return $this->postJson('/api/v1/login', $credentials)->assertOk()['token'];
    }

    public function test_session_lifetime(): void
    {
        $token = $this->account('test@example.com');
        $this->withToken($token)->postJson('/api/v1/logout')->assertNoContent();
        $this->getJson('/api/v1/bookings')->assertUnauthorized();
        $token = $this->account('other@example.com');
        $this->travel(25)->hours();
        $this->withToken($token)->getJson('/api/v1/bookings')->assertUnauthorized();
    }

    public function test_account_booking(): void
    {
        $this->seed();
        $trip = DB::table('trips')->where('departure_utc', '>', now())->first();
        DB::table('trips')->where('id', $trip->id)->update(['available' => 2]);
        $url = '/api/v1/bookings';
        $body = ['trip_id' => $trip->id, 'passengers' => ['Asha', 'Ravi'], 'total_paise' => 1];
        $this->postJson($url, $body)->assertUnauthorized();
        $token = $this->account('owner@example.com');
        $this->withToken($token);
        $result = $this->postJson($url, $body)->assertCreated()->assertJsonPath('total_paise', 2 * $trip->fare_paise)->assertJsonPath('trip.available', 0);
        $this->postJson($url, $body)->assertConflict();
        $this->getJson($url)->assertJsonPath('data.0.id', $result['id']);
        $other = $this->account('other@example.com');
        $this->withToken($other)->getJson($url)->assertJsonCount(0, 'data');
        $url .= '/'.$result['id'];
        $this->getJson($url)->assertNotFound();
        $this->deleteJson($url)->assertNotFound();
        $this->withToken($token)->getJson($url)->assertJsonPath('status', 'reserved');
        for ($i = 0; $i < 2; $i++) {
            $this->deleteJson($url)->assertOk()->assertJsonPath('status', 'cancelled')->assertJsonPath('trip.available', 2);
        }
    }
}
