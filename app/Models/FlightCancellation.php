<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FlightCancellation extends Model
{
    protected $fillable = [
        'flight_booking_id',
        'cancellation_reference',
        'reason_type',
        'reason',
        'status',
        'cancellation_fee_paise',
        'refund_amount_paise',
        'requested_at',
        'processed_at',
        'is_demo',
    ];

    protected $casts = [
        'requested_at' => 'datetime',
        'processed_at' => 'datetime',
        'is_demo' => 'boolean',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(FlightBooking::class, 'flight_booking_id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(FlightRefund::class, 'flight_cancellation_id');
    }
}
