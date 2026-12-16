<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\FlightOfferController;
use App\Http\Controllers\TransitController;
use App\Http\Controllers\TravelController;
use App\Http\Controllers\TrainController;
use App\Http\Controllers\Api\ExploreController;
use App\Http\Middleware\CountSearch;
use App\Http\Middleware\RequireAccount;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\FlightBookingController;


Route::prefix('v1')->middleware(['throttle:60,1', 'cache.headers:private;no_store'])->group(function () {

Route::get('health', function () {
    return response()->json([
        'status' => 'healthy',
        'app' => 'Travel Booking API',
    ]);
});
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1,signup');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1,signin');

    Route::get('trips', [TravelController::class, 'search'])->middleware(CountSearch::class);
    Route::get('trips/{id}', [TravelController::class, 'detail'])->whereNumber('id');
    Route::get('locations', [TravelController::class, 'locations']);

    // Explore APIs
    Route::get('explore/destinations', [ExploreController::class, 'index']);
    Route::get('explore/destinations/{slug}', [ExploreController::class, 'show']);

    Route::middleware(RequireAccount::class)->group(function () {

        Route::get('transit/cities', [TransitController::class, 'cities']);

        Route::post('transit/search', [TransitController::class, 'search'])
            ->middleware(['throttle:5,1,transit', CountSearch::class]);

        Route::post('flights/offers', [FlightOfferController::class, 'search'])
            ->middleware(['throttle:5,1,flightapi', CountSearch::class]);

        Route::get('me', [AuthController::class, 'profile']);
        Route::post('logout', [AuthController::class, 'logout']);

        Route::get('bookings', [TravelController::class, 'index']);
        Route::post('bookings', [TravelController::class, 'book']);
        Route::get('bookings/{id}', [TravelController::class, 'show'])->whereUuid('id');
        Route::delete('bookings/{id}', [TravelController::class, 'cancel'])->whereUuid('id');

        Route::post('trains/search', [TrainController::class, 'search'])
            ->middleware(['throttle:5,1,train-search', CountSearch::class]);

        Route::get('flight-booking/flights/{flightId}', [FlightBookingController::class, 'showDemo']);

        Route::post('flight-booking/bookings', [FlightBookingController::class, 'createDemoBooking']);

        Route::post(
    'flight-booking/bookings/{bookingId}/passengers',
    [FlightBookingController::class, 'storePassengers']
)->whereNumber('bookingId');

      Route::get(
    'flight-booking/flights/{flightId}/seats',
    [FlightBookingController::class, 'availableSeats']
);

Route::post(
    'flight-booking/bookings/{bookingId}/seats',
    [FlightBookingController::class, 'storeSeat']
)->whereNumber('bookingId');

Route::get(
    'flight-booking/flights/{flightId}/addons',
    [FlightBookingController::class, 'availableAddons']
);

Route::post(
    'flight-booking/bookings/{bookingId}/addons',
    [FlightBookingController::class, 'storeAddons']
)->whereNumber('bookingId');


Route::get(
    'flight-booking/bookings/{bookingId}/review',
    [FlightBookingController::class, 'reviewBooking']
)->whereNumber('bookingId');

Route::post(
    'flight-booking/bookings/{bookingId}/payment',
    [FlightBookingController::class, 'processDemoPayment']
)->whereNumber('bookingId');



Route::get(
    'flight-booking/bookings/{bookingId}/confirmation',
    [FlightBookingController::class, 'confirmation']
)->whereNumber('bookingId');

Route::get(
    'flight-booking/my-trips',
    [FlightBookingController::class, 'myTrips']
);

Route::get(
    'flight-booking/my-trips/{bookingId}',
    [FlightBookingController::class, 'myTripDetails']
)->whereNumber('bookingId');

Route::get('flight-booking/pnr/{pnr}', [FlightBookingController::class, 'pnrStatus']);

Route::post(
    'flight-booking/bookings/{bookingId}/cancellation',
    [FlightBookingController::class, 'requestCancellation']
)->whereNumber('bookingId');

Route::get(
    'flight-booking/bookings/{bookingId}/refund-status',
    [FlightBookingController::class, 'refundStatus']
)->whereNumber('bookingId');

    });
});
