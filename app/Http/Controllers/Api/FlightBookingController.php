<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use App\Models\FlightBooking;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\FlightPassenger;
use Illuminate\Support\Facades\DB;
use App\Models\FlightSeat;
use App\Models\FlightAddon;
use App\Models\FlightPayment;
use App\Models\FlightCancellation;
use App\Models\FlightRefund;
// use App\Models\FlightCancellation;


class FlightBookingController extends Controller
{
    public function createDemoBooking(Request $request): JsonResponse
{
    $validated = $request->validate([
        'flight_id' => ['required', 'in:DEMO-FLT-001'],
    ]);

    $booking = FlightBooking::create([
        'user_id' => $request->user()->id,
        'booking_reference' => 'DEMO-' . strtoupper(Str::random(10)),
        'provider' => 'demo',
        'flight_snapshot' => [
            'flight_id' => 'DEMO-FLT-001',
            'airline' => 'Air India',
            'flight_number' => 'AI 101',
            'origin' => 'Mumbai (BOM)',
            'destination' => 'Delhi (DEL)',
            'departure' => '2027-01-15 08:00',
            'arrival' => '2027-01-15 10:15',
            'duration' => '2h 15m',
            'cabin_class' => 'Economy',
        ],
        'booking_status' => 'pending_payment',
        'payment_status' => 'pending',
        'currency' => 'INR',
        'base_fare_paise' => 450000,
        'taxes_paise' => 85000,
        'addons_total_paise' => 0,
        'total_amount_paise' => 535000,
        'is_demo' => true,
    ]);

    return response()->json([
        'success' => true,
        'message' => 'Demo draft booking created successfully.',
        'data' => [
            'booking_id' => $booking->id,
            'booking_reference' => $booking->booking_reference,
            'booking_status' => $booking->booking_status,
            'payment_status' => $booking->payment_status,
            'total_amount' => 5350,
            'currency' => 'INR',
            'is_demo' => true,
        ],
    ], 201);
}
    /**
     * Display demo flight details and fare breakdown.
     */
    public function showDemo(string $flightId): JsonResponse
    {
        $flights = [
            'DEMO-FLT-001' => [
                'flight_id' => 'DEMO-FLT-001',
                'airline' => 'Air India',
                'airline_code' => 'AI',
                'flight_number' => 'AI 101',
                'origin' => [
                    'code' => 'BOM',
                    'city' => 'Mumbai',
                    'airport' => 'Chhatrapati Shivaji Maharaj International Airport',
                ],
                'destination' => [
                    'code' => 'DEL',
                    'city' => 'Delhi',
                    'airport' => 'Indira Gandhi International Airport',
                ],
                'departure' => [
                    'date' => '2027-01-15',
                    'time' => '08:00',
                ],
                'arrival' => [
                    'date' => '2027-01-15',
                    'time' => '10:15',
                ],
                'duration' => '2h 15m',
                'stops' => 0,
                'cabin_class' => 'Economy',
                'fare' => [
                    'currency' => 'INR',
                    'base_fare_paise' => 450000,
                    'taxes_paise' => 85000,
                    'total_amount_paise' => 535000,
                    'total_amount' => 5350.00,
                ],
                'bookable' => false,
                'is_demo' => true,
            ],
        ];

        if (!isset($flights[$flightId])) {
            return response()->json([
                'success' => false,
                'message' => 'Demo flight not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Demo flight details retrieved successfully.',
            'data' => $flights[$flightId],
        ]);
    }




public function storePassengers(Request $request, int $bookingId): JsonResponse
{
    $validated = $request->validate([
        'passengers' => ['required', 'array', 'min:1', 'max:9'],

        'passengers.*.title' => ['nullable', 'string', 'max:10'],
        'passengers.*.first_name' => ['required', 'string', 'max:100'],
        'passengers.*.last_name' => ['required', 'string', 'max:100'],
        'passengers.*.date_of_birth' => ['required', 'date', 'before:today'],
        'passengers.*.gender' => ['nullable', 'string', 'max:20'],
        'passengers.*.email' => ['nullable', 'email', 'max:255'],
        'passengers.*.phone' => ['nullable', 'string', 'max:20'],
        'passengers.*.passenger_type' => ['required', 'in:adult,child,infant'],

        'passengers.*.passport_number' => ['nullable', 'string', 'max:100'],
        'passengers.*.passport_country' => ['nullable', 'string', 'max:100'],
        'passengers.*.passport_expiry' => ['nullable', 'date', 'after:today'],
    ]);

    $booking = FlightBooking::where('id', $bookingId)
        ->where('user_id', $request->user()->id)
        ->where('is_demo', true)
        ->where('booking_status', 'pending_payment')
        ->first();

    if (!$booking) {
        return response()->json([
            'success' => false,
            'message' => 'Demo draft booking not found or is no longer editable.',
        ], 404);
    }

    if ($booking->passengers()->exists()) {
        return response()->json([
            'success' => false,
            'message' => 'Passenger details have already been added.',
        ], 409);
    }

    $savedPassengers = DB::transaction(function () use ($booking, $validated) {
        $passengers = [];

        foreach ($validated['passengers'] as $passengerData) {
            $passengers[] = $booking->passengers()->create($passengerData);
        }

        return $passengers;
    });

    return response()->json([
        'success' => true,
        'message' => 'Passenger details saved successfully.',
        'data' => [
            'booking_id' => $booking->id,
            'booking_reference' => $booking->booking_reference,
            'passenger_count' => count($savedPassengers),
            'passengers' => collect($savedPassengers)->map(function ($passenger) {
                return [
                    'id' => $passenger->id,
                    'first_name' => $passenger->first_name,
                    'last_name' => $passenger->last_name,
                    'passenger_type' => $passenger->passenger_type,
                ];
            }),
            'is_demo' => true,
        ],
    ], 201);
}
  



public function availableSeats(string $flightId): JsonResponse
{
    $this->expireAbandonedBookings();
    if ($flightId !== 'DEMO-FLT-001') {
        return response()->json([
            'success' => false,
            'message' => 'Demo flight not found.',
        ], 404);
    }

    // Find seats already selected for this demo flight.
   $selectedSeats = FlightSeat::where('flight_number', 'AI 101')
    ->where('status', 'selected')
    ->whereHas('booking', function ($query) {
        $query->where(function ($q) {
            $q->where(function ($active) {
                $active->where('booking_status', 'confirmed')
                    ->where('payment_status', 'paid');
            })->orWhere(function ($pending) {
                $pending->where('booking_status', 'pending_payment')
                    ->where('payment_status', 'pending')
                    ->where('created_at', '>', now()->subMinutes(30));
            });
        });
    })
    ->pluck('seat_number')
    ->toArray();

    $seats = [];

    foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $row) {
        for ($number = 1; $number <= 6; $number++) {
            $seatNumber = $number . $row;
            $isAvailable = !in_array($seatNumber, $selectedSeats, true);

            $seats[] = [
                'seat_number' => $seatNumber,
                'seat_type' => $number <= 2 ? 'window' : 'standard',
                'price' => $number <= 2 ? 500 : 0,
                'currency' => 'INR',
                'available' => $isAvailable,
                'status' => $isAvailable ? 'available' : 'selected',
                'is_demo' => true,
            ];
        }
    }

    return response()->json([
        'success' => true,
        'message' => 'Demo seat map retrieved successfully.',
        'data' => [
            'flight_id' => $flightId,
            'cabin_class' => 'Economy',
            'seats' => $seats,
            'is_demo' => true,
        ],
    ]);
}

  




public function storeSeat(Request $request, int $bookingId): JsonResponse
{
    $this->expireAbandonedBookings();
    $validated = $request->validate([
        'passenger_id' => ['required', 'integer'],
        'seat_number' => [
            'required',
            'string',
            'regex:/^[1-6][A-F]$/',
        ],
    ]);

    $booking = FlightBooking::where('id', $bookingId)
        ->where('user_id', $request->user()->id)
        ->where('is_demo', true)
        ->where('booking_status', 'pending_payment')
        ->first();

    if (!$booking) {
        return response()->json([
            'success' => false,
            'message' => 'Demo draft booking not found or is no longer editable.',
        ], 404);
    }

    $passenger = $booking->passengers()
        ->where('id', $validated['passenger_id'])
        ->first();

    if (!$passenger) {
        return response()->json([
            'success' => false,
            'message' => 'Passenger does not belong to this booking.',
        ], 422);
    }

    if ($booking->seats()->where('flight_passenger_id', $passenger->id)->exists()) {
        return response()->json([
            'success' => false,
            'message' => 'A seat has already been selected for this passenger.',
        ], 409);
    }

    $seatNumber = $validated['seat_number'];

   $alreadySelected = FlightSeat::where('flight_number', 'AI 101')
    ->where('seat_number', $seatNumber)
    ->where('status', 'selected')
    ->whereHas('booking', function ($query) {
        $query->where(function ($q) {
            $q->where(function ($active) {
                $active->where('booking_status', 'confirmed')
                    ->where('payment_status', 'paid');
            })->orWhere(function ($pending) {
                $pending->where('booking_status', 'pending_payment')
                    ->where('payment_status', 'pending');
            });
        });
    })
    ->exists();

    if ($alreadySelected) {
        return response()->json([
            'success' => false,
            'message' => 'This seat has already been selected in this booking.',
        ], 409);
    }

    $rowNumber = (int) substr($seatNumber, 0, 1);
    $isWindow = $rowNumber <= 2;

   $seat = $booking->seats()->create([
    'flight_passenger_id' => $passenger->id,
        'flight_number' => 'AI 101',
        'seat_number' => $seatNumber,
        'seat_type' => $isWindow ? 'window' : 'standard',
        'price_paise' => $isWindow ? 50000 : 0,
        'status' => 'selected',
        'is_demo' => true,
    ]);

    return response()->json([
        'success' => true,
        'message' => 'Demo seat selected successfully.',
        'data' => [
            'booking_id' => $booking->id,
            'passenger_id' => $passenger->id,
            'seat' => [
                'id' => $seat->id,
                'flight_number' => $seat->flight_number,
                'seat_number' => $seat->seat_number,
                'seat_type' => $seat->seat_type,
                'price' => $seat->price_paise / 100,
                'currency' => 'INR',
            ],
            'is_demo' => true,
        ],
    ], 201);
}


/**
 * Get available demo baggage, meals and other add-ons.
 */
public function availableAddons(string $flightId): JsonResponse
{
    if ($flightId !== 'DEMO-FLT-001') {
        return response()->json([
            'success' => false,
            'message' => 'Demo flight not found.',
        ], 404);
    }

    $addons = [
        [
            'addon_type' => 'baggage',
            'addon_code' => 'BAG-5KG',
            'addon_name' => 'Extra Baggage 5 KG',
            'description' => 'Additional checked baggage allowance.',
            'price' => 1500,
            'currency' => 'INR',
            'is_demo' => true,
        ],
        [
            'addon_type' => 'baggage',
            'addon_code' => 'BAG-10KG',
            'addon_name' => 'Extra Baggage 10 KG',
            'description' => 'Additional checked baggage allowance.',
            'price' => 2500,
            'currency' => 'INR',
            'is_demo' => true,
        ],
        [
            'addon_type' => 'meal',
            'addon_code' => 'MEAL-VEG',
            'addon_name' => 'Vegetarian Meal',
            'description' => 'Demo vegetarian meal selection.',
            'price' => 350,
            'currency' => 'INR',
            'is_demo' => true,
        ],
        [
            'addon_type' => 'meal',
            'addon_code' => 'MEAL-NONVEG',
            'addon_name' => 'Non-Vegetarian Meal',
            'description' => 'Demo non-vegetarian meal selection.',
            'price' => 450,
            'currency' => 'INR',
            'is_demo' => true,
        ],
        [
            'addon_type' => 'priority',
            'addon_code' => 'PRIORITY-BOARD',
            'addon_name' => 'Priority Boarding',
            'description' => 'Demo priority boarding option.',
            'price' => 500,
            'currency' => 'INR',
            'is_demo' => true,
        ],
    ];

    return response()->json([
        'success' => true,
        'message' => 'Demo add-ons retrieved successfully.',
        'data' => [
            'flight_id' => $flightId,
            'addons' => $addons,
            'is_demo' => true,
        ],
    ]);
}



public function storeAddons(Request $request, int $bookingId): JsonResponse
{
    $validated = $request->validate([
        'addons' => ['required', 'array', 'min:1', 'max:10'],
        'addons.*.passenger_id' => ['required', 'integer'],
        'addons.*.addon_code' => [
            'required',
            'string',
            'in:BAG-5KG,BAG-10KG,MEAL-VEG,MEAL-NONVEG,PRIORITY-BOARD',
        ],
        'addons.*.quantity' => ['required', 'integer', 'min:1', 'max:5'],
    ]);

    $booking = FlightBooking::where('id', $bookingId)
        ->where('user_id', $request->user()->id)
        ->where('is_demo', true)
        ->where('booking_status', 'pending_payment')
        ->first();

    if (!$booking) {
        return response()->json([
            'success' => false,
            'message' => 'Demo draft booking not found or is no longer editable.',
        ], 404);
    }

    $catalogue = [
        'BAG-5KG' => [
            'type' => 'baggage',
            'name' => 'Extra Baggage 5 KG',
            'price' => 150000,
        ],
        'BAG-10KG' => [
            'type' => 'baggage',
            'name' => 'Extra Baggage 10 KG',
            'price' => 250000,
        ],
        'MEAL-VEG' => [
            'type' => 'meal',
            'name' => 'Vegetarian Meal',
            'price' => 35000,
        ],
        'MEAL-NONVEG' => [
            'type' => 'meal',
            'name' => 'Non-Vegetarian Meal',
            'price' => 45000,
        ],
        'PRIORITY-BOARD' => [
            'type' => 'priority',
            'name' => 'Priority Boarding',
            'price' => 50000,
        ],
    ];

    // Verify every passenger belongs to this booking.
    foreach ($validated['addons'] as $item) {
        $passengerExists = $booking->passengers()
            ->where('id', $item['passenger_id'])
            ->exists();

        if (!$passengerExists) {
            return response()->json([
                'success' => false,
                'message' => 'One or more passengers do not belong to this booking.',
            ], 422);
        }
    }

    $result = DB::transaction(function () use ($booking, $validated, $catalogue) {
        $total = 0;
        $savedAddons = [];

        foreach ($validated['addons'] as $item) {
            $option = $catalogue[$item['addon_code']];
            $lineTotal = $option['price'] * $item['quantity'];

            $addon = $booking->addons()->create([
                'flight_passenger_id' => $item['passenger_id'],
                'addon_type' => $option['type'],
                'addon_code' => $item['addon_code'],
                'addon_name' => $option['name'],
                'quantity' => $item['quantity'],
                'price_paise' => $option['price'],
                'currency' => 'INR',
                'is_demo' => true,
            ]);

            $total += $lineTotal;

            $savedAddons[] = [
                'id' => $addon->id,
                'passenger_id' => $item['passenger_id'],
                'addon_code' => $addon->addon_code,
                'addon_name' => $addon->addon_name,
                'quantity' => $addon->quantity,
                'unit_price' => $option['price'] / 100,
                'total_price' => $lineTotal / 100,
                'currency' => 'INR',
            ];
        }

        // Include existing seat charges and previous add-ons.
        $seatTotal = (int) $booking->seats()->sum('price_paise');

        $booking->addons_total_paise =
            (int) $booking->addons()->sum(
                DB::raw('price_paise * quantity')
            );

        $booking->total_amount_paise =
            (int) $booking->base_fare_paise
            + (int) $booking->taxes_paise
            + $seatTotal
            + (int) $booking->addons_total_paise;

        $booking->save();

        return [
            'saved_addons' => $savedAddons,
            'addons_total_paise' => $booking->addons_total_paise,
            'total_amount_paise' => $booking->total_amount_paise,
        ];
    });

    return response()->json([
        'success' => true,
        'message' => 'Demo add-ons saved successfully.',
        'data' => [
            'booking_id' => $booking->id,
            'addons' => $result['saved_addons'],
            'addons_total' => $result['addons_total_paise'] / 100,
            'total_amount' => $result['total_amount_paise'] / 100,
            'currency' => 'INR',
            'is_demo' => true,
        ],
    ], 201);
}



public function reviewBooking(Request $request, int $bookingId): JsonResponse
{
    $booking = FlightBooking::where('id', $bookingId)
        ->where('user_id', $request->user()->id)
        ->where('is_demo', true)
        ->with([
            'passengers',
            'seats',
            'addons',
        ])
        ->first();

    if (!$booking) {
        return response()->json([
            'success' => false,
            'message' => 'Demo booking not found.',
        ], 404);
    }

    $passengers = $booking->passengers->map(function ($passenger) {
        return [
            'id' => $passenger->id,
            'title' => $passenger->title,
            'first_name' => $passenger->first_name,
            'last_name' => $passenger->last_name,
            'date_of_birth' => $passenger->date_of_birth,
            'passenger_type' => $passenger->passenger_type,
        ];
    });

    $seats = $booking->seats->map(function ($seat) {
        return [
            'id' => $seat->id,
            'passenger_id' => $seat->flight_passenger_id,
            'flight_number' => $seat->flight_number,
            'seat_number' => $seat->seat_number,
            'seat_type' => $seat->seat_type,
            'price' => $seat->price_paise / 100,
            'currency' => 'INR',
        ];
    });

    $addons = $booking->addons->map(function ($addon) {
        return [
            'id' => $addon->id,
            'passenger_id' => $addon->flight_passenger_id,
            'addon_type' => $addon->addon_type,
            'addon_code' => $addon->addon_code,
            'addon_name' => $addon->addon_name,
            'quantity' => $addon->quantity,
            'unit_price' => $addon->price_paise / 100,
            'total_price' => ($addon->price_paise * $addon->quantity) / 100,
            'currency' => $addon->currency,
        ];
    });

    $seatTotal = (int) $booking->seats->sum('price_paise');
    $addonTotal = (int) $booking->addons->sum(
        fn ($addon) => $addon->price_paise * $addon->quantity
    );

    return response()->json([
        'success' => true,
        'message' => 'Booking review retrieved successfully.',
        'data' => [
            'booking_id' => $booking->id,
            'booking_reference' => $booking->booking_reference,
            'booking_status' => $booking->booking_status,
            'payment_status' => $booking->payment_status,

            'flight' => $booking->flight_snapshot,

            'passengers' => $passengers,
            'seats' => $seats,
            'addons' => $addons,

            'fare_breakdown' => [
                'base_fare' => $booking->base_fare_paise / 100,
                'taxes' => $booking->taxes_paise / 100,
                'seats_total' => $seatTotal / 100,
                'addons_total' => $addonTotal / 100,
                'grand_total' => (
                    $booking->base_fare_paise
                    + $booking->taxes_paise
                    + $seatTotal
                    + $addonTotal
                ) / 100,
                'currency' => 'INR',
            ],

            'is_demo' => true,
        ],
    ]);
}



public function processDemoPayment(Request $request, int $bookingId): JsonResponse
{
    $validated = $request->validate([
        'payment_method' => ['required', 'in:demo_success,demo_failure'],
    ]);

    $booking = FlightBooking::where('id', $bookingId)
        ->where('user_id', $request->user()->id)
        ->where('is_demo', true)
        ->where('booking_status', 'pending_payment')
        ->first();

    if (!$booking) {
        return response()->json([
            'success' => false,
            'message' => 'Demo booking not found or payment is not pending.',
        ], 404);
    }

    if ($booking->passengers()->count() < 1) {
        return response()->json([
            'success' => false,
            'message' => 'Add passenger details before payment.',
        ], 422);
    }

    $paymentSucceeded = $validated['payment_method'] === 'demo_success';

    $result = DB::transaction(function () use ($booking, $paymentSucceeded, $validated) {
        $paymentReference = 'PAY-DEMO-' . strtoupper(Str::random(10));

        $payment = $booking->payments()->create([
            'payment_reference' => $paymentReference,
            'provider' => 'demo',
            'payment_method' => $validated['payment_method'],
            'amount_paise' => $booking->total_amount_paise,
            'currency' => 'INR',
            'payment_status' => $paymentSucceeded ? 'success' : 'failed',
            'failure_reason' => $paymentSucceeded ? null : 'Simulated demo payment failure.',
            'paid_at' => $paymentSucceeded ? now() : null,
            'is_demo' => true,
        ]);

        $booking->payment_status = $paymentSucceeded ? 'paid' : 'failed';

        if ($paymentSucceeded) {
            $booking->booking_status = 'confirmed';
        }

        $booking->save();

        return $payment;
    });

    return response()->json([
        'success' => true,
        'message' => $paymentSucceeded
            ? 'Demo payment successful.'
            : 'Demo payment failed as requested.',
        'data' => [
            'booking_id' => $booking->id,
            'booking_reference' => $booking->booking_reference,
            'payment_reference' => $result->payment_reference,
            'payment_status' => $result->payment_status,
            'booking_status' => $booking->booking_status,
            'amount' => $result->amount_paise / 100,
            'currency' => $result->currency,
            'is_demo' => true,
        ],
    ], 201);
}

public function confirmation(Request $request, int $bookingId): JsonResponse
{
   $userId = $request->user()->id;
$booking = FlightBooking::where('id', $bookingId)
    ->where('user_id', $userId)
    ->where('is_demo', true)
        ->with(['passengers', 'seats', 'addons', 'payments'])
        ->first();

    if (!$booking) {
        return response()->json([
            'success' => false,
            'message' => 'Demo booking not found.',
        ], 404);
    }

    if (
        $booking->booking_status !== 'confirmed' ||
        $booking->payment_status !== 'paid'
    ) {
        return response()->json([
            'success' => false,
            'message' => 'Booking is not confirmed. Complete demo payment first.',
        ], 422);
    }

    // Generate PNR once, after successful demo payment.
    if (!$booking->pnr) {
        $booking->pnr = strtoupper(Str::random(6));
        $booking->save();
    }

    $flight = $booking->flight_snapshot ?? [];

    return response()->json([
        'success' => true,
        'message' => 'Demo booking confirmed successfully.',
        'data' => [
            'booking_id' => $booking->id,
            'booking_reference' => $booking->booking_reference,
            'pnr' => $booking->pnr,
            'booking_status' => $booking->booking_status,
            'payment_status' => $booking->payment_status,

            'ticket_number' => 'DEMO-TKT-' . $booking->id,

            'flight' => $flight,

            'passengers' => $booking->passengers,
            'seats' => $booking->seats,
            'addons' => $booking->addons,

            'total_amount' => $booking->total_amount_paise / 100,
            'currency' => $booking->currency,

            'is_demo' => true,
            'ticket_notice' => 'Demo ticket only. This is not a valid airline ticket.',
        ],
    ]);
}




public function myTrips(Request $request): JsonResponse
{
    $bookings = FlightBooking::where('user_id', $request->user()->id)
        ->where('is_demo', true)
        ->with(['passengers', 'seats', 'addons'])
        ->latest()
        ->get();

    return response()->json([
        'success' => true,
        'message' => 'My demo trips retrieved successfully.',
        'data' => $bookings->map(function ($booking) {
            return [
                'booking_id' => $booking->id,
                'booking_reference' => $booking->booking_reference,
                'pnr' => $booking->pnr,
                'booking_status' => $booking->booking_status,
                'payment_status' => $booking->payment_status,
                'flight' => $booking->flight_snapshot,
                'passenger_count' => $booking->passengers->count(),
                'total_amount' => $booking->total_amount_paise / 100,
                'currency' => $booking->currency,
                'is_demo' => true,
            ];
        }),
    ]);
}

public function myTripDetails(Request $request, int $bookingId): JsonResponse
{
    $booking = FlightBooking::where('id', $bookingId)
        ->where('user_id', $request->user()->id)
        ->where('is_demo', true)
        ->with(['passengers', 'seats', 'addons'])
        ->first();

    if (!$booking) {
        return response()->json([
            'success' => false,
            'message' => 'Demo trip not found.',
        ], 404);
    }

    return response()->json([
        'success' => true,
        'message' => 'Demo trip details retrieved successfully.',
        'data' => [
            'booking_id' => $booking->id,
            'booking_reference' => $booking->booking_reference,
            'pnr' => $booking->pnr,
            'booking_status' => $booking->booking_status,
            'payment_status' => $booking->payment_status,
            'flight' => $booking->flight_snapshot,
            'passengers' => $booking->passengers->map(function ($passenger) {
                return [
                    'id' => $passenger->id,
                    'title' => $passenger->title,
                    'first_name' => $passenger->first_name,
                    'last_name' => $passenger->last_name,
                    'passenger_type' => $passenger->passenger_type,
                ];
            }),
            'seats' => $booking->seats,
            'addons' => $booking->addons,
            'total_amount' => $booking->total_amount_paise / 100,
            'currency' => $booking->currency,
            'is_demo' => true,
        ],
    ]);
}



public function pnrStatus(Request $request, string $pnr): JsonResponse
{
    $booking = FlightBooking::where('user_id', $request->user()->id)
        ->where('is_demo', true)
        ->where('pnr', strtoupper($pnr))
        ->with('passengers')
        ->first();

    if (!$booking) {
        return response()->json([
            'success' => false,
            'message' => 'PNR not found.',
        ], 404);
    }

    return response()->json([
        'success' => true,
        'message' => 'Demo PNR status retrieved successfully.',
        'data' => [
            'pnr' => $booking->pnr,
            'booking_reference' => $booking->booking_reference,
            'booking_status' => $booking->booking_status,
            'payment_status' => $booking->payment_status,
            'flight' => $booking->flight_snapshot,
            'passenger_count' => $booking->passengers->count(),
            'is_demo' => true,
            'notice' => 'Demo PNR status only. This is not an actual airline reservation.',
        ],
    ]);
}


public function requestCancellation(Request $request, int $bookingId): JsonResponse
{
    $request->validate([
        'reason_type' => 'required|in:change_of_plan,medical,other',
        'reason' => 'nullable|string|max:500',
    ]);

    $booking = FlightBooking::where('id', $bookingId)
        ->where('user_id', $request->user()->id)
        ->where('is_demo', true)
        ->first();

    if (!$booking) {
        return response()->json([
            'success' => false,
            'message' => 'Demo booking not found.',
        ], 404);
    }

    if ($booking->booking_status !== 'confirmed' ||
        $booking->payment_status !== 'paid') {
        return response()->json([
            'success' => false,
            'message' => 'Only confirmed and paid bookings can be cancelled.',
        ], 422);
    }

    $existingCancellation = $booking->cancellations()
        ->whereIn('status', ['requested', 'processing', 'processed'])
        ->exists();

    if ($existingCancellation) {
        return response()->json([
            'success' => false,
            'message' => 'A cancellation request already exists.',
        ], 409);
    }

    // Demo policy: 10% cancellation fee.
    $cancellationFee = (int) round($booking->total_amount_paise * 0.10);
    $refundAmount = max(0, $booking->total_amount_paise - $cancellationFee);

    $cancellation = $booking->cancellations()->create([
        'cancellation_reference' => 'CAN-DEMO-' . strtoupper(Str::random(10)),
        'reason_type' => $request->reason_type,
        'reason' => $request->reason,
        'status' => 'requested',
        'cancellation_fee_paise' => $cancellationFee,
        'refund_amount_paise' => $refundAmount,
        'requested_at' => now(),
        'is_demo' => true,
    ]);

    return response()->json([
        'success' => true,
        'message' => 'Demo cancellation request submitted successfully.',
        'data' => [
            'cancellation_id' => $cancellation->id,
            'cancellation_reference' => $cancellation->cancellation_reference,
            'booking_reference' => $booking->booking_reference,
            'status' => $cancellation->status,
            'total_amount' => $booking->total_amount_paise / 100,
            'cancellation_fee' => $cancellationFee / 100,
            'estimated_refund' => $refundAmount / 100,
            'currency' => $booking->currency,
            'is_demo' => true,
            'notice' => 'Demo cancellation only. No actual airline cancellation or refund has been processed.',
        ],
    ], 201);
}


public function refundStatus(Request $request, int $bookingId): JsonResponse
{
    $booking = FlightBooking::where('id', $bookingId)
        ->where('user_id', $request->user()->id)
        ->where('is_demo', true)
        ->with(['cancellations.refunds'])
        ->first();

    if (!$booking) {
        return response()->json([
            'success' => false,
            'message' => 'Demo booking not found.',
        ], 404);
    }

    $cancellation = $booking->cancellations()
        ->latest()
        ->first();

    if (!$cancellation) {
        return response()->json([
            'success' => false,
            'message' => 'No cancellation or refund request found.',
        ], 404);
    }

    $refund = $cancellation->refunds()->latest()->first();

    return response()->json([
        'success' => true,
        'message' => 'Demo refund status retrieved successfully.',
        'data' => [
            'booking_reference' => $booking->booking_reference,
            'cancellation_reference' => $cancellation->cancellation_reference,
            'cancellation_status' => $cancellation->status,
            'refund' => $refund ? [
                'refund_reference' => $refund->refund_reference,
                'refund_status' => $refund->refund_status,
                'refund_amount' => $refund->refund_amount_paise / 100,
                'currency' => $refund->currency,
            ] : [
                'refund_reference' => null,
                'refund_status' => 'not_created',
                'refund_amount' => $cancellation->refund_amount_paise / 100,
                'currency' => $booking->currency,
            ],
            'is_demo' => true,
            'notice' => 'Demo refund status only. No actual money has been transferred.',
        ],
    ]);
}




private function expireAbandonedBookings(): void
{
    $expiredBookings = FlightBooking::where('is_demo', true)
        ->where('booking_status', 'pending_payment')
        ->where('payment_status', 'pending')
        ->where('created_at', '<=', now()->subMinutes(30))
        ->get();

    foreach ($expiredBookings as $booking) {
        \Illuminate\Support\Facades\DB::transaction(function () use ($booking) {
            $lockedBooking = FlightBooking::where('id', $booking->id)
                ->lockForUpdate()
                ->first();

            if (
                !$lockedBooking ||
                $lockedBooking->booking_status !== 'pending_payment' ||
                $lockedBooking->payment_status !== 'pending'
            ) {
                return;
            }

            $lockedBooking->update([
                'booking_status' => 'expired',
            ]);

            $lockedBooking->seats()
                ->where('status', 'selected')
                ->update([
                    'status' => 'released',
                ]);
        });
    }
}
}
