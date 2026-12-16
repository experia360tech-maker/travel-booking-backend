<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flight_passengers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('flight_booking_id')
                ->constrained('flight_bookings')
                ->cascadeOnDelete();

            $table->string('title', 10)->nullable();
            $table->string('first_name');
            $table->string('last_name');
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 20)->nullable();

            $table->string('email')->nullable();
            $table->string('phone', 25)->nullable();

            $table->string('passenger_type', 20)->default('adult');

            $table->string('passport_number')->nullable();
            $table->string('passport_country', 3)->nullable();
            $table->date('passport_expiry')->nullable();

            $table->timestamps();

            $table->index(['flight_booking_id', 'passenger_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_passengers');
    }
};
