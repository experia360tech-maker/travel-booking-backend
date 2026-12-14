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
        $this->assertSame(1, preg_match('/^[a-f0-9]{32}$/m', \Artisan::output(), $matches));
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
        $this->get('/admin')->assertOk()->assertSee($user->email);
        $this->get('/admin/users?q='.$user->id.'nonexistent')->assertOk()->assertDontSee($user->email);
        $this->get('/admin/users')->assertOk()->assertSee($user->email);
        $this->get('/admin/trips?mode=flight')->assertOk()->assertSee('Flight');
        $this->get('/admin/bookings?user='.$user->id.'&status=cancelled')->assertOk()->assertSee('train passenger')->assertDontSee('flight passenger');
        $this->get('/admin/bookings?mode=bus')->assertOk()->assertSee('bus passenger')->assertDontSee('train passenger');
    }
}
