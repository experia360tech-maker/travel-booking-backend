<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TransitController extends Controller
{
    private const CITIES = ['delhi', 'jaipur', 'mumbai', 'pune', 'bengaluru', 'chennai', 'hyderabad', 'kolkata', 'agra', 'ahmedabad', 'surat', 'mysuru', 'lucknow', 'chandigarh', 'kochi', 'indore', 'bhopal', 'nagpur', 'patna', 'varanasi'];

    private const VEHICLES = [
        'bus' => ['BUS', 'INTERCITY_BUS', 'TROLLEYBUS'],
        'train' => ['RAIL', 'COMMUTER_TRAIN', 'HEAVY_RAIL', 'HIGH_SPEED_TRAIN', 'LONG_DISTANCE_TRAIN'],
    ];

    public function cities(): array
    {
        return ['cities' => self::CITIES];
    }

    public function search(Request $request)
    {
        $data = $request->validate([
            'mode' => 'required|in:train,bus',
            'origin' => ['required', 'string', Rule::in(self::CITIES)],
            'destination' => ['required', 'string', 'different:origin', Rule::in(self::CITIES)],
            'departure_date' => 'required|date_format:Y-m-d',
            'departure_time' => 'required|date_format:H:i',
        ]);
        $start = CarbonImmutable::parse($data['departure_date'].' '.$data['departure_time'], 'Asia/Kolkata');
        if ($start->isPast() || $start->gt(now()->addDays(100))) {
            throw ValidationException::withMessages(['departure_date' => 'Choose a future departure within 100 days (IST).']);
        }
        $key = config('services.google_routes.key');
        if (blank($key)) {
            return response()->json(['message' => 'Configure GOOGLE_ROUTES_API_KEY on the server.'], 503);
        }
        $mode = $data['mode'];
        try {
            $response = Http::acceptJson()->withoutRedirecting()->connectTimeout(5)->timeout(25)->withHeaders([
                'X-Goog-Api-Key' => $key,
                'X-Goog-FieldMask' => 'routes.duration,routes.legs.steps.travelMode,routes.legs.steps.transitDetails',
            ])->post('https://routes.googleapis.com/directions/v2:computeRoutes', [
                'origin' => ['address' => $data['origin'].', India'],
                'destination' => ['address' => $data['destination'].', India'],
                'travelMode' => 'TRANSIT',
                'departureTime' => $start->utc()->toRfc3339String(),
                'transitPreferences' => ['allowedTravelModes' => [strtoupper($mode)]],
                'computeAlternativeRoutes' => true,
                'languageCode' => 'en',
                'regionCode' => 'IN',
            ]);
        } catch (ConnectionException) {
            return response()->json(['message' => 'Transit provider unavailable.'], 504);
        }
        $body = $response->json();
        if (! $response->successful() || ! is_array($body) || ! is_array($body['routes'] ?? []) || isset($body['error'])) {
            return response()->json(['message' => 'Google Routes search failed.', 'provider_status' => $response->status()], $response->status() === 429 ? 429 : 502);
        }
        $journeys = [];
        foreach ($body['routes'] ?? [] as $route) {
            $segments = $this->segments($route, $mode);
            if ($segments && CarbonImmutable::parse($segments[0]['departure'])->setTimezone('Asia/Kolkata')->toDateString() === $data['departure_date']) {
                $journeys[] = ['duration' => $route['duration'] ?? null, 'segments' => $segments];
            }
        }

        return ['provider' => 'Google Maps', 'mode' => $mode, 'bookable' => false, 'journeys' => $journeys];
    }

    // Google treats allowedTravelModes as a preference and can return mixed journeys.
    private function segments(array $route, string $mode): array
    {
        $segments = [];
        foreach (data_get($route, 'legs.*.steps.*') ?? [] as $step) {
            if (($step['travelMode'] ?? null) === 'WALK') {
                continue;
            }
            $details = $step['transitDetails'] ?? [];
            $line = $details['transitLine'] ?? [];
            $stops = $details['stopDetails'] ?? [];
            if (! in_array($line['vehicle']['type'] ?? null, self::VEHICLES[$mode], true) || ! isset($stops['departureTime'],$stops['arrivalTime'])) {
                return [];
            }
            $segments[] = [
                'line' => $line['nameShort'] ?? $line['shortName'] ?? $line['name'] ?? null,
                'agencies' => $line['agencies'] ?? [],
                'from' => $stops['departureStop']['name'] ?? null,
                'to' => $stops['arrivalStop']['name'] ?? null,
                'departure' => $stops['departureTime'],
                'arrival' => $stops['arrivalTime'],
            ];
        }

        return $segments;
    }
}
