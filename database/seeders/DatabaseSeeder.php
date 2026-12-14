<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $routes = [
            ['train', 'delhi', 'jaipur', 550, 270],
            ['bus', 'delhi', 'jaipur', 650, 330],
            ['bus', 'bengaluru', 'chennai', 800, 360],
            ['train', 'mumbai', 'pune', 350, 210],
            ['flight', 'delhi', 'mumbai', 4500, 130],
            ['flight', 'delhi', 'dubai', 14500, 230],
            ['flight', 'mumbai', 'singapore', 18000, 335],
        ];
        $zones = ['dubai' => 'Asia/Dubai', 'singapore' => 'Asia/Singapore'];
        $rows = [];
        foreach ($routes as [$mode,$a,$b,$fare,$minutes]) {
            foreach ([[$a, $b], [$b, $a]] as [$origin,$destination]) {
                if ($mode !== 'flight' && (isset($zones[$origin]) || isset($zones[$destination]))) {
                    throw new \LogicException('Only flights may cross borders.');
                }
                $start = now($zones[$origin] ?? 'Asia/Kolkata')->startOfDay()->addHours(10)->toImmutable();
                foreach (range(0, 30) as $day) {
                    $local = $start->addDays($day);
                    $rows[] = ['mode' => $mode, 'origin' => $origin, 'destination' => $destination,
                        'departure_date' => $local->toDateString(), 'departure_utc' => $local->utc(),
                        'arrival_utc' => $local->utc()->addMinutes($minutes), 'fare_paise' => $fare * 100, 'available' => 24];
                }
            }
        }
        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('trips')->insertOrIgnore($chunk);
        }
    }
}
