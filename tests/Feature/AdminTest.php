<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_admin(): void
    {
        $args = ['email' => 'new@example.com', '--create' => true];
        $this->artisan('admin:access', $args)->expectsQuestion('New admin password', 'test-password')
            ->expectsQuestion('Confirm password', 'different')->assertFailed();
        $this->assertDatabaseCount('users', 0);
        $this->artisan('admin:access', $args)->expectsQuestion('New admin password', '')
            ->expectsQuestion('New admin password', 'short')
            ->expectsQuestion('New admin password', 'test-password')
            ->expectsQuestion('Confirm password', 'test-password')->assertSuccessful();
        $this->post('/admin/login', ['email' => $args['email'], 'password' => 'test-password'])->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
        $this->artisan('admin:access', $args)->assertFailed();
    }

    public function test_generated_admin_password(): void
    {
        $args = ['email' => 'generated@example.com', '--create' => true, '--generate' => true];
        $this->withoutMockingConsoleOutput();
        $this->assertSame(0, \Artisan::call('admin:access', $args));
        $this->assertSame(1, preg_match('/^[a-f0-9]{32}$/m', str_replace("\r\n", "\n", \Artisan::output()), $matches));
        $this->post('/admin/login', ['email' => $args['email'], 'password' => $matches[0]])->assertRedirect('/admin');
        $this->assertSame(1, \Artisan::call('admin:access', $args));
    }

    public function test_admin_access(): void
    {
        $user = User::factory()->create();
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk();
        $data = ['email' => $user->email, 'password' => 'password'];
        $this->post('/admin/login', $data)->assertSessionHasErrors('email');
        $this->artisan('admin:access', ['email' => $user->email])->assertSuccessful();
        $this->post('/admin/login', $data)->assertRedirect('/admin');
        $this->get('/admin')->assertOk()->assertSee('No bookings yet');
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
        $this->actingAs(User::factory()->create())->get('/admin/users')->assertForbidden();
    }

    public function test_dashboard_data(): void
    {
        $this->withoutExceptionHandling();
        $this->seed();
        $user = User::factory()->create(['api_token_hash' => hash('sha256', 'demo'), 'api_token_expires_at' => now()->addHour()]);
        foreach (['flight', 'bus', 'train'] as $mode) {
            $trip = DB::table('trips')->where('mode', $mode)->where('departure_utc', '>', now())->first();
            $res = $this->withToken('demo')->postJson('/api/v1/bookings', ['trip_id' => $trip->id, 'passengers' => [$mode.' passenger']])->assertCreated();
        }
        $this->deleteJson('/api/v1/bookings/'.$res['id'])->assertOk();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin')->assertOk()->assertSee($user->email)
            ->assertViewHas('cities', fn ($cities) => $cities->sum('reservations') === 2
                && $cities->pluck('reservations')->all() === $cities->pluck('reservations')->sortDesc()->values()->all());
        $this->get('/admin/users?q='.$user->id.'nonexistent')->assertOk()->assertDontSee($user->email);
        $this->get('/admin/users')->assertOk()->assertSee($user->email);
        $this->get('/admin/trips?mode=flight')->assertOk()->assertSee('Flight');
        $this->get('/admin/bookings?user='.$user->id.'&status=cancelled')->assertOk()->assertSee('train passenger')->assertDontSee('flight passenger');
        $this->get('/admin/bookings?mode=bus')->assertOk()->assertSee('bus passenger')->assertDontSee('train passenger');
    }

    public function test_inventory_and_traveller_flow(): void
    {
        $user = User::factory()->create(['api_token_hash' => hash('sha256', 'demo'), 'api_token_expires_at' => now()->addHour()]);
        $this->withToken('demo')->getJson('/api/v1/me')->assertOk()->assertJsonPath('email', $user->email);
        $this->actingAs($user)->post('/admin/trips')->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $data = ['mode' => 'bus', 'origin' => 'Pune', 'destination' => 'Mumbai',
            'departure' => now('Asia/Kolkata')->addDays(2)->format('Y-m-d\TH:i'),
            'minutes' => 180, 'available' => 8, 'fare' => '120.50'];
        $this->post('/admin/trips', $data)->assertSessionHasNoErrors();
        $trip = DB::table('trips')->first();
        $url = '/admin/trips/'.$trip->id;
        $this->get('/admin/buses')->assertOk()->assertSee('Manage');
        $this->getJson('/api/v1/locations')->assertJsonFragment(['origin' => 'pune']);
        $this->getJson('/api/v1/trips/'.$trip->id)->assertJsonPath('trip.fare_paise', 12050);
        $edit = ['previous' => 8, 'previous_fare' => 12050, 'available' => 10, 'fare' => '150'];
        $this->patch($url, $edit)->assertSessionHasNoErrors();
        $this->patch($url, $edit)->assertSessionHasErrors('trip');
        $res = $this->postJson('/api/v1/bookings', ['trip_id' => $trip->id, 'passengers' => ['Demo']])->assertCreated();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->delete($url)->assertSessionHasErrors('trip');
        $this->delete('/admin/bookings/'.$res['id'])->assertRedirect();
        $this->delete('/admin/bookings/'.$res['id'])->assertRedirect();
        $this->assertDatabaseHas('trips', ['id' => $trip->id, 'available' => 10]);
        $this->delete('/admin/users/'.$user->id.'/session')->assertRedirect();
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_provider_searches_are_admin_only_and_separate_from_demo_inventory(): void
    {
        config(['services.flightapi.key' => 'fake', 'services.railcore.key' => 'fake']);
        \Illuminate\Support\Facades\Http::fakeSequence()
            ->push(['itineraries' => [['leg_ids' => ['a'], 'pricing_options' => [['price' => ['amount' => 3210]]]]],
                'legs' => [['id' => 'a', 'departure' => '09:00', 'arrival' => '11:00']]])
            ->push(['success' => true, 'data' => ['trains' => [['trainName' => 'Demo Express'], ['trainNumber' => '12345']]]])
            ->push(['success' => true, 'data' => ['trains' => []]]);
        $date = now()->addWeek()->toDateString();
        $this->actingAs(User::factory()->create())->post('/admin/trains/search')->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/flights')->assertOk()->assertSee('FlightAPI');
        $this->get('/admin/trains')->assertOk()->assertSee('RailCore');
        \Illuminate\Support\Facades\Http::assertNothingSent();
        $this->post('/admin/flights/search', ['origin' => 'del', 'destination' => 'bom', 'departure_date' => $date])
            ->assertRedirect('/admin/flights');
        $this->get('/admin/flights')->assertOk()->assertSee('3,210.00');
        $rail = ['origin' => 'NDLS', 'destination' => 'BCT', 'departure_date' => $date];
        $this->post('/admin/trains/search', $rail)->assertRedirect('/admin/trains');
        $this->get('/admin/trains')->assertOk()->assertSee('Demo Express')->assertSee('12345');
        $this->get('/admin')->assertOk()->assertSee('2 trains')->assertSee('1 flight offer');
        $this->post('/admin/trains/search', $rail)->assertRedirect('/admin/trains');
        $this->get('/admin/trains')->assertOk()->assertSee('No trains found for this search');
        $this->assertDatabaseCount('trips', 0);
        $this->travel(11)->minutes();
        $this->get('/admin')->assertDontSee('1 flight offer');
    }

    public function test_railcore_no_trains_is_an_empty_result_only_for_the_documented_error(): void
    {
        config(['services.railcore.key' => 'fake']);
        \Illuminate\Support\Facades\Http::fakeSequence()
            ->push(['success' => false, 'error' => ['code' => 'NO_TRAINS_FOUND']], 404)
            ->push(['success' => false, 'error' => ['code' => 'OTHER']], 404);
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $data = ['origin' => 'NDLS', 'destination' => 'BCT', 'departure_date' => now()->addWeek()->toDateString()];
        $this->post('/admin/trains/search', $data)->assertSessionHasNoErrors();
        $this->get('/admin/trains')->assertOk()->assertSee('0 trains')->assertSee('No trains found');
        $this->post('/admin/trains/search', $data)->assertSessionHasErrors('provider');
    }

    public function test_trip_menu_and_hotel_access(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/hotels')->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin')->assertOk()->assertSee('aria-expanded="false"', false);
        foreach (['trips','trains','flights','buses','hotels'] as $page) {
            $this->get('/admin/'.$page)->assertOk()->assertSee('aria-expanded="true"', false)
                ->assertSeeInOrder(['All Trips','Trains','Flights','Buses','Hotels']);
        }
        $this->get('/admin/hotels')->assertSee('Hotelbeds')->assertDontSee('Add demo trip');
    }

    public function test_admin_creates_accounts_and_filters_roles(): void
    {
        $data = ['name' => 'New Account', 'email' => 'New@example.com', 'role' => 'admin',
            'password' => 'sample-password', 'password_confirmation' => 'sample-password'];
        $this->actingAs(User::factory()->create())->post('/admin/users', $data)->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->from('/admin/users')->post('/admin/users', $data + ['current_password' => 'wrong'])
            ->assertSessionHasErrorsIn('account', 'current_password');
        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
        $this->get('/admin/users')->assertOk()->assertSee('Your current admin password');
        $this->post('/admin/users', $data + ['current_password' => 'password'])->assertRedirect('/admin/users?role=admin');
        $data['role'] = 'traveller';
        $data['email'] = 'guest@example.com';
        $this->post('/admin/users', $data + ['is_admin' => true])->assertRedirect('/admin/users?role=traveller');
        $this->get('/admin/users?role=traveller')->assertSee('guest@example.com')->assertDontSee('new@example.com');
        $this->get('/admin/users?role=admin')->assertSee('new@example.com')->assertDontSee('guest@example.com');
        $this->post('/admin/logout');
        $this->post('/admin/login', $data)->assertSessionHasErrors('email');
        $this->postJson('/api/v1/login', $data)->assertOk()->assertJsonStructure(['token']);
        $data['email'] = 'new@example.com';
        $this->post('/admin/login', $data)->assertRedirect('/admin');
    }
}
