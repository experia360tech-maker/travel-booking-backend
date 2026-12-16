<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlightRefund extends Model
{
    protected $fillable = [
        'flight_booking_id',
        'flight_cancellation_id',
        'refund_reference',
        'provider_reference',
        'refund_status',
        'refund_amount_paise',
        'currency',
        'failure_reason',
        'requested_at',
        'processed_at',
        'is_demo',
    ];

    protected $casts = [
        'refund_amount_paise' => 'integer',
        'requested_at' => 'datetime',
        'processed_at' => 'datetime',
        'is_demo' => 'boolean',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(FlightBooking::class, 'flight_booking_id');
    }

    public function cancellation(): BelongsTo
    {
        return $this->belongsTo(
            FlightCancellation::class,
            'flight_cancellation_id'
        );
    }
}
