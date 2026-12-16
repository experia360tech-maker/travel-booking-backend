
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flight_addons', function (Blueprint $table) {
            $table->id();

            $table->foreignId('flight_booking_id')
                ->constrained('flight_bookings')
                ->cascadeOnDelete();

            $table->foreignId('flight_passenger_id')
                ->nullable()
                ->constrained('flight_passengers')
                ->nullOnDelete();

            // baggage, meal, priority, other
            $table->string('addon_type', 30);

            $table->string('addon_code')->nullable();
            $table->string('addon_name');

            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('price_paise')->default(0);

            $table->string('currency', 3)->default('INR');

            $table->boolean('is_demo')->default(true);

            $table->timestamps();

            $table->index(['flight_booking_id', 'addon_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_addons');
    }
};
