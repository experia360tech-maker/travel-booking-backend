<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FlightBooking extends Model
{
    protected $fillable = [
        'user_id',
        'booking_reference',
        'pnr',
        'provider',
        'provider_booking_id',
        'flight_snapshot',
        'booking_status',
        'payment_status',
        'currency',
        'base_fare_paise',
        'taxes_paise',
        'addons_total_paise',
        'total_amount_paise',
        'is_demo',
    ];

    protected $casts = [
        'flight_snapshot' => 'array',
        'is_demo' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function passengers(): HasMany
    {
        return $this->hasMany(FlightPassenger::class);
    }

    public function seats(): HasMany
    {
        return $this->hasMany(FlightSeat::class);
    }

    public function addons(): HasMany
    {
        return $this->hasMany(FlightAddon::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FlightPayment::class);
    }

    public function cancellations(): HasMany
    {
        return $this->hasMany(FlightCancellation::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(FlightRefund::class);
    }
}
