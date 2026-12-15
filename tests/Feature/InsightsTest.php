<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InsightsTest extends TestCase
{
    use RefreshDatabase;

    public function test_overview_tracks_activity_and_provider_usage(): void
    {
        $this->withoutExceptionHandling();
        $this->seed();
        $date = now()->addWeek()->toDateString();
        $this->getJson('/api/v1/trips?destination=mumbai&departure_date='.$date)->assertOk();
        $this->getJson('/api/v1/trips?destination=mumbai&departure_date='.$date)->assertOk();
        $this->assertDatabaseHas('destination_searches', ['destination'=>'mumbai','hits'=>2]);
        config(['services.railcore.key'=>'fake']);
        Http::fakeSequence()->push(['success'=>true, 'data'=>['trains'=>[]]], 200, ['X-RailCore-RateLimit-Day-Remaining'=>'12']);
        User::factory()->create(['api_token_hash'=>hash('sha256','demo'), 'api_token_expires_at'=>now()->addHour()]);
        $this->withToken('demo')->postJson('/api/v1/trains/search', ['origin'=>'NDLS','destination'=>'MMCT','departure_date'=>$date])->assertOk();
        $trip = DB::table('trips')->where('destination','mumbai')->where('departure_date',$date)->first();
        foreach (range(1,3) as $n) {
            $booking = $this->postJson('/api/v1/bookings',['trip_id'=>$trip->id,'passengers'=>['Test']])->assertCreated();
        }
        $this->deleteJson('/api/v1/bookings/'.$booking['id'])->assertOk();
        $this->actingAs(User::factory()->create(['is_admin'=>true]));
        foreach (['daily'=>7,'weekly'=>8,'monthly'=>12] as $period=>$length) {
            $this->get('/admin?period='.$period.'&month='.substr($date,0,7))->assertOk()
                ->assertSee('Booking trends')->assertSee('12 remaining / day')->assertSee('data-city="mumbai"',false)
                ->assertSee('Notifications')->assertViewHas('insights', fn ($data) =>
                    count($data['series']) === $length && $data['returning'] === 1
                    && array_sum(array_column($data['series'],'reserved')) === $trip->fare_paise * 2
                    && array_sum(array_column($data['series'],'voided')) === $trip->fare_paise);
        }
        $this->get('/admin/bookings?destination=mumbai&status=reserved')->assertOk()
            ->assertViewHas('rows', fn ($rows) => $rows->total() === 2);
        $this->get('/admin/bookings?destination=delhi&status=reserved')->assertOk()
            ->assertViewHas('rows', fn ($rows) => $rows->total() === 0);
        Http::assertSentCount(1);
    }

    public function test_downloads_require_admin_and_return_real_files(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/reports/pdf')->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin'=>true]));
        foreach (['pdf'=>'%PDF-', 'xlsx'=>'PK'] as $format=>$magic) {
            $response = $this->get('/admin/reports/'.$format.'?period=monthly')->assertOk()
                ->assertDownload('wayline-monthly.'.$format);
            $contents = $response->getContent();
            $this->assertStringStartsWith($magic, $contents);
            if ($format === 'pdf') {
                $this->assertStringEndsWith('%%EOF', trim($contents));
                $this->assertStringContainsString('/Type /Page', $contents);
            } elseif (class_exists(\ZipArchive::class)) {
                $file = tmpfile();
                fwrite($file, $contents);
                fflush($file);
                $zip = new \ZipArchive();
                $this->assertTrue($zip->open(stream_get_meta_data($file)['uri']) === true);
                $this->assertStringContainsString('Reserved INR', $zip->getFromName('xl/sharedStrings.xml'));
                $this->assertSame(13, substr_count($zip->getFromName('xl/worksheets/sheet1.xml'), '<row '));
                $zip->close();
                fclose($file);
            }
        }
    }
}
