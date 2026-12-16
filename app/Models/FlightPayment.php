<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlightPayment extends Model
{
    protected $fillable = [
        'flight_booking_id',
        'payment_reference',
        'transaction_reference',
        'provider',
        'payment_method',
        'amount_paise',
        'currency',
        'payment_status',
        'failure_reason',
        'paid_at',
        'is_demo',
    ];

    protected $casts = [
        'amount_paise' => 'integer',
        'paid_at' => 'datetime',
        'is_demo' => 'boolean',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(FlightBooking::class, 'flight_booking_id');
    }
}
