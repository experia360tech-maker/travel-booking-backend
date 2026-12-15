<?php

namespace App;

use Illuminate\Support\Facades\DB;

class BookingCancellation
{
    public static function run(string $id, int $tripId, int $seats): void
    {
        DB::transaction(function () use ($id, $tripId, $seats) {
            $changed = DB::table('bookings')->where('id', $id)->where('trip_id', $tripId)
                ->whereNull('cancelled_at')->update(['cancelled_at' => now()]);
            if ($changed) {
                $restored = DB::table('trips')->where('id', $tripId)->where('departure_utc', '>', now())
                    ->increment('available', $seats);
                abort_unless($restored, 409, 'Trip already departed.');
            }
        });
    }
}
