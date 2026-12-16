<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flight_bookings', function (Blueprint $table) {
            $table->id();

            // Account that created the booking
            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            // Booking reference
            $table->string('booking_reference')->unique();
            $table->string('pnr')->nullable()->index();

            // Provider information
            $table->string('provider')->default('demo');
            $table->string('provider_booking_id')->nullable();

            // Flight details snapshot
            $table->json('flight_snapshot');

            // Booking status
            $table->string('booking_status')->default('pending_payment');
            $table->string('payment_status')->default('pending');

            // Fare amounts stored in paise
            $table->string('currency', 3)->default('INR');
            $table->unsignedBigInteger('base_fare_paise')->default(0);
            $table->unsignedBigInteger('taxes_paise')->default(0);
            $table->unsignedBigInteger('addons_total_paise')->default(0);
            $table->unsignedBigInteger('total_amount_paise')->default(0);

            // Demo indicator
            $table->boolean('is_demo')->default(true);

            $table->timestamps();

            $table->index(['user_id', 'booking_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_bookings');
    }
};
