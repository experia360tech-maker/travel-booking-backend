<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlightSeat extends Model
{
    protected $fillable = [
        'flight_booking_id',
        'flight_passenger_id',
        'flight_number',
        'seat_number',
        'seat_type',
        'price_paise',
        'status',
        'is_demo',
    ];

    protected $casts = [
        'is_demo' => 'boolean',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(FlightBooking::class, 'flight_booking_id');
    }

    public function passenger(): BelongsTo
    {
        return $this->belongsTo(FlightPassenger::class, 'flight_passenger_id');
    }
}
