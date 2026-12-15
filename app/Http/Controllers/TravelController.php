<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TravelController extends Controller
{
    public function locations()
    {
        $trips = DB::table('trips')->where('departure_utc', '>', now())->where('available', '>', 0);

        return ['routes' => $trips->select('mode', 'origin', 'destination')->distinct()
            ->orderBy('origin')->orderBy('destination')->get()];
    }

    public function detail(int $id)
    {
        $trip = DB::table('trips')->where('departure_utc', '>', now())->find($id);
        abort_unless($trip, 404);

        return ['demo' => true, 'currency' => 'INR', 'trip' => $trip];
    }

    public function search(Request $request)
    {
        $filters = $request->validate([
            'mode' => 'sometimes|in:train,bus,flight',
            'origin' => 'sometimes|string|max:64',
            'destination' => 'sometimes|string|max:64|different:origin',
            'departure_date' => 'required|date_format:Y-m-d',
            'seats' => 'sometimes|integer|min:1|max:6',
        ]);
        $query = DB::table('trips')->where('departure_date', $filters['departure_date'])
            ->where('departure_utc', '>', now())->where('available', '>=', $filters['seats'] ?? 1);
        foreach (['mode', 'origin', 'destination'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, Str::lower($filters[$field]));
            }
        }

        return ['demo' => true, 'currency' => 'INR', 'trips' => $query->orderBy('departure_utc')->get()];
    }

    public function book(Request $request)
    {
        $data = $request->validate([
            'trip_id' => 'required|integer|exists:trips,id',
            'passengers' => 'required|array|list|min:1|max:6',
            'passengers.*' => 'required|string|max:100',
        ]);
        $userId = $request->user()->id;
        $id = (string) Str::uuid();
        DB::transaction(function () use ($data, $userId, $id) {
            $count = count($data['passengers']);
            $trip = DB::table('trips')->where('id', $data['trip_id']);
            $updated = (clone $trip)->where('departure_utc', '>', now())
                ->where('available', '>=', $count)->decrement('available', $count);
            abort_unless($updated, 409, 'Trip departed or insufficient seats.');
            DB::table('bookings')->insert([
                'id' => $id, 'trip_id' => $data['trip_id'], 'user_id' => $userId,
                'passengers' => Crypt::encryptString(json_encode($data['passengers'], JSON_THROW_ON_ERROR)),
                'total_paise' => $trip->value('fare_paise') * $count, 'created_at' => now(),
            ]);
        });

        return response()->json($this->show($request, $id), 201);
    }

    public function index(Request $request)
    {
        return DB::table('bookings')->join('trips', 'trips.id', '=', 'bookings.trip_id')
            ->where('bookings.user_id', $request->user()->id)
            ->select('bookings.id', 'trip_id', 'mode', 'origin', 'destination', 'departure_utc', 'total_paise', 'created_at', 'cancelled_at')
            ->orderByDesc('created_at')->orderByDesc('bookings.id')->paginate(20);
    }

    public function show(Request $request, string $id)
    {
        $booking = DB::table('bookings')->where('id', $id)->where('user_id', $request->user()->id)->first();
        abort_unless($booking, 404);

        return ['demo' => true, 'id' => $id, 'status' => $booking->cancelled_at ? 'cancelled' : 'reserved',
            'currency' => 'INR', 'total_paise' => $booking->total_paise,
            'passengers' => json_decode(Crypt::decryptString($booking->passengers), true),
            'trip' => DB::table('trips')->find($booking->trip_id)];
    }

    public function cancel(Request $request, string $id)
    {
        $booking = $this->show($request, $id);
        \App\BookingCancellation::run($id, $booking['trip']->id, count($booking['passengers']));

        return $this->show($request,$id);
    }
}
