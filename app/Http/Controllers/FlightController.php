
<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class FlightController extends Controller
{
    public function search(Request $request)
    {
        $validated = $request->validate([
            'from' => 'required|string|size:3',
            'to' => 'required|string|size:3|different:from',
            'date' => 'required|date_format:Y-m-d',
        ]);

        $apiKey = config('services.flightapi.key');

        if (!$apiKey) {
            return response()->json([
                'success' => false,
                'message' => 'FlightAPI key is missing.',
            ], 500);
        }

        try {
            $response = Http::timeout(30)->get(
                "https://api.flightapi.io/onewaytrip/{$apiKey}",
                [
                    'departure_airport_code' => strtoupper($validated['from']),
                    'arrival_airport_code' => strtoupper($validated['to']),
                    'departure_date' => $validated['date'],
                ]
            );

            if ($response->failed()) {
                return response()->json([
                    'success' => false,
                    'message' => 'FlightAPI request failed.',
                    'error' => $response->json(),
                ], $response->status());
            }

            return response()->json([
                'success' => true,
                'flights' => $response->json(),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to connect to FlightAPI.',
            ], 500);
        }
    }
}
