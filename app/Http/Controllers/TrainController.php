<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class TrainController extends Controller
{
    public function search(Request $request)
    {
        $data = $request->validate([
            'origin' => 'required|string|regex:/^[A-Z0-9]{2,5}$/',
            'destination' => 'required|string|different:origin|regex:/^[A-Z0-9]{2,5}$/',
            'departure_date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'quota' => 'sometimes|in:GN,TQ',
            'match' => 'sometimes|in:station,city',
        ]);

        $key = config('services.railcore.key');

        if (blank($key)) {
            return response()->json([
                'message' => 'Configure RAILCORE_KEY in .env',
            ], 503);
        }

        try {
            $response = Http::acceptJson()
                ->withHeaders([
                    'X-RailCore-Key' => $key,
                ])
                ->connectTimeout(5)
                ->timeout(25)
                ->get(
                    config('services.railcore.base_url') . '/routes/trains',
                    [
                        'from' => $data['origin'],
                        'to' => $data['destination'],
                        'date' => $data['departure_date'],
                        'quota' => $data['quota'] ?? 'GN',
                        'match' => $data['match'] ?? 'station',
                    ]
                );
        } catch (ConnectionException) {
            return response()->json([
                'message' => 'RailCore service unavailable.',
            ], 504);
        }

        $body = $response->json();

        if (!$response->successful() || !is_array($body) || ($body['success'] ?? false) !== true) {
            return response()->json([
                'message' => 'RailCore train search failed.',
                'provider_status' => $response->status(),
                'provider_error' => data_get($body, 'error.code'),
            ], $response->status() === 429 ? 429 : 502);
        }

        return response()->json([
            'provider' => 'railcore',
            'bookable' => false,
            'origin' => $data['origin'],
            'destination' => $data['destination'],
            'departure_date' => $data['departure_date'],
            'trains' => $body['data']['trains'] ?? [],
            'meta' => $body['meta'] ?? null,
        ]);
    }
}
