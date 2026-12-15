<?php

namespace App;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardInsights
{
    public function trend(string $period): array
    {
        [$unit, $length, $format] = match ($period) {
            'weekly' => ['week', 8, 'd M'],
            'monthly' => ['month', 12, 'M y'],
            default => ['day', 7, 'd M'],
        };
        $start = CarbonImmutable::now('Asia/Kolkata')->startOf($unit)->sub($unit, $length - 1);
        $series = [];
        for ($i = 0; $i < $length; $i++) {
            $date = $start->add($unit, $i);
            $series[$date->toDateString()] = ['label' => $date->format($format), 'bookings' => 0,
                'cancelled' => 0, 'reserved' => 0, 'voided' => 0];
        }
        $rows = DB::table('bookings')->where('created_at', '>=', $start->utc())
            ->select('created_at', 'total_paise', 'cancelled_at')->cursor();
        foreach ($rows as $row) {
            $key = CarbonImmutable::parse($row->created_at, 'UTC')->setTimezone('Asia/Kolkata')->startOf($unit)->toDateString();
            if (isset($series[$key])) {
                $series[$key]['bookings']++;
                $series[$key]['cancelled'] += (int) (bool) $row->cancelled_at;
                $series[$key][$row->cancelled_at ? 'voided' : 'reserved'] += $row->total_paise;
            }
        }

        return $series;
    }

    public function overview(Request $request): array
    {
        $request->validate(['period' => 'sometimes|in:daily,weekly,monthly', 'month' => 'sometimes|date_format:Y-m']);
        $period = $request->input('period', 'daily');
        $series = $this->trend($period);
        $now = CarbonImmutable::now('Asia/Kolkata');
        $month = $request->filled('month')
            ? CarbonImmutable::createFromFormat('!Y-m', $request->input('month'), 'Asia/Kolkata')
            : $now->startOfMonth();
        $departures = DB::table('trips')->where('departure_utc', '>', now())
            ->whereBetween('departure_date', [$month->toDateString(), $month->endOfMonth()->toDateString()])
            ->selectRaw('departure_date, count(*) as total')->groupBy('departure_date')->pluck('total', 'departure_date');
        $active = DB::table('bookings as b')->join('trips as t', 't.id', '=', 'b.trip_id')->whereNull('b.cancelled_at');
        $split = (clone $active)->selectRaw('mode, count(*) as total')->groupBy('mode')->pluck('total', 'mode');
        $destinations = (clone $active)->selectRaw('destination, count(*) as total')->groupBy('destination')
            ->orderByDesc('total')->pluck('total', 'destination');
        $customers = (clone $active)->join('users as u', 'u.id', '=', 'b.user_id')->where('u.is_admin', false)
            ->selectRaw('u.id, u.name, count(*) as total, sum(b.total_paise) as amount')
            ->groupBy('u.id', 'u.name')->orderByDesc('total')->orderByDesc('amount')->orderBy('u.id');
        $returning = DB::query()->fromSub((clone $customers)->reorder()->havingRaw('count(*) > 1'), 'repeat_users')->count();
        $leaders = $customers->limit(10)->get();
        $signups = DB::table('users')->where('is_admin', false)->where('created_at', '>=', $now->subDays(30)->utc())->count();
        $searches = DB::table('destination_searches')->orderByDesc('hits')->orderBy('destination')->limit(5)->get();
        $health = [];
        foreach (['RailCore'=>'railcore', 'FlightAPI'=>'flightapi', 'Google Routes'=>'google_routes', 'Hotelbeds'=>'hotelbeds'] as $name=>$key) {
            $health[$name] = [
                'configured' => filled(config("services.$key.key")) && ($key !== 'hotelbeds' || filled(config('services.hotelbeds.secret'))),
                'last' => Cache::get('provider-health:'.$name),
            ];
        }

        $events = DB::table('bookings')->selectRaw("id, created_at as happened, 'Booked' as action")
            ->unionAll(DB::table('bookings')->whereNotNull('cancelled_at')->selectRaw("id, cancelled_at as happened, 'Cancelled' as action"))
            ->unionAll(DB::table('users')->selectRaw("id, created_at as happened, 'Joined' as action"))
            ->orderByDesc('happened')->limit(6)->get();

        return compact('period','series','month','departures','split','destinations','returning','leaders','signups','searches','health','events');
    }
}
