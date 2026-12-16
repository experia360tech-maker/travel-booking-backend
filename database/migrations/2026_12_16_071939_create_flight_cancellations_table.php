
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flight_cancellations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('flight_booking_id')
                ->constrained('flight_bookings')
                ->cascadeOnDelete();

            $table->string('cancellation_reference')->unique();

            // customer_request, airline_cancelled, other
            $table->string('reason_type', 40)->nullable();
            $table->text('reason')->nullable();

            // requested, approved, rejected, completed
            $table->string('status')->default('requested');

            $table->unsignedBigInteger('cancellation_fee_paise')->default(0);
            $table->unsignedBigInteger('refund_amount_paise')->default(0);

            $table->timestamp('requested_at')->nullable();
            $table->timestamp('processed_at')->nullable();

            $table->boolean('is_demo')->default(true);

            $table->timestamps();

            $table->index(['flight_booking_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_cancellations');
    }
};
