<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class FlightOfferController extends Controller
{
    public function search(Request $request)
    {
        $data = $request->validate([
            'origin' => 'required|string|regex:/^[A-Z]{3}$/',
            'destination' => 'required|string|regex:/^[A-Z]{3}$/|different:origin',
            'departure_date' => 'required|date_format:Y-m-d|after:today',
            'adults' => 'sometimes|integer|min:1|max:6',
        ]);
        $key = config('services.flightapi.key');
        if (blank($key)) {
            return response()->json(['message' => 'Configure FLIGHTAPI_KEY on the server.'], 503);
        }

        $adults = (int) ($data['adults'] ?? 1);
        $route = implode('/', [$data['origin'], $data['destination'], $data['departure_date'], $adults, 0, 0, 'Economy', 'INR']);
        $cacheKey = 'flightapi:'.hash('sha256', $key.'/'.$route);
        if ($cached = Cache::get($cacheKey)) {
            return $cached;
        }

        // The provider embeds the secret in the URL. Never forward exceptions or raw errors.
        try {
            $response = Http::acceptJson()->withoutRedirecting()->connectTimeout(5)->timeout(45)
                ->get('https://api.flightapi.io/onewaytrip/'.rawurlencode($key).'/'.$route);
        } catch (ConnectionException) {
            return response()->json(['message' => 'FlightAPI unavailable.'], 504);
        }
        if (! $response->successful()) {
            return response()->json(['message' => 'FlightAPI search failed. Check provider credentials and credits.', 'provider_status' => $response->status()], $response->status() === 429 ? 429 : 502);
        }
        $body = $response->json();
        if (! is_array($body['itineraries'] ?? null) || ! array_is_list($body['itineraries'])) {
            return response()->json(['message' => 'Unexpected FlightAPI response.'], 502);
        }
        $legs = collect($body['legs'] ?? [])->keyBy('id');
        $carriers = collect($body['carriers'] ?? [])->pluck('name', 'id');
        $offers = [];
        foreach ($body['itineraries'] as $itinerary) {
            $leg = $legs->get(data_get($itinerary, 'leg_ids.0'));
            $price = collect($itinerary['pricing_options'] ?? [])->pluck('price.amount')->filter(fn ($price) => is_numeric($price))->min();
            if (! isset($leg['departure'],$leg['arrival']) || $price === null) {
                continue;
            }
            $offers[] = [
                'origin' => $data['origin'], 'destination' => $data['destination'],
                'departure' => $leg['departure'], 'arrival' => $leg['arrival'],
                'stops' => $leg['stop_count'] ?? null,
                'airlines' => collect($leg['marketing_carrier_ids'] ?? [])->map(fn ($id) => $carriers->get($id))->filter()->values()->all(),
                'amount' => $price, 'currency' => 'INR',
            ];
        }
        if (! $offers && $body['itineraries']) {
            return response()->json(['message' => 'Incomplete FlightAPI response.'], 502);
        }
        $result = ['provider' => 'flightapi', 'bookable' => false, 'adults' => $adults, 'searched_at' => now()->toISOString(), 'offers' => $offers];
        Cache::put($cacheKey, $result, 600);

        return $result;
    }
}
