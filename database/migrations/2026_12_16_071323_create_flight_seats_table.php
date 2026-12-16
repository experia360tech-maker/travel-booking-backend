
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flight_seats', function (Blueprint $table) {
            $table->id();

            $table->foreignId('flight_booking_id')
                ->constrained('flight_bookings')
                ->cascadeOnDelete();

            $table->foreignId('flight_passenger_id')
                ->nullable()
                ->constrained('flight_passengers')
                ->nullOnDelete();

            // Seat information
            $table->string('flight_number')->nullable();
            $table->string('seat_number', 10);
            $table->string('seat_type', 30)->nullable();

            // Price in paise
            $table->unsignedBigInteger('price_paise')->default(0);

            // Demo seat selection
            $table->string('status')->default('selected');
            $table->boolean('is_demo')->default(true);

            $table->timestamps();

            $table->index(['flight_booking_id', 'seat_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_seats');
    }
};
