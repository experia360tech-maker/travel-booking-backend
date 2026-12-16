
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flight_refunds', function (Blueprint $table) {
            $table->id();

            $table->foreignId('flight_booking_id')
                ->constrained('flight_bookings')
                ->cascadeOnDelete();

            $table->foreignId('flight_cancellation_id')
                ->nullable()
                ->constrained('flight_cancellations')
                ->nullOnDelete();

            $table->string('refund_reference')->unique();
            $table->string('provider_reference')->nullable();

            // pending, processed, failed
            $table->string('refund_status')->default('pending');

            $table->unsignedBigInteger('refund_amount_paise');
            $table->string('currency', 3)->default('INR');

            $table->text('failure_reason')->nullable();

            $table->timestamp('requested_at')->nullable();
            $table->timestamp('processed_at')->nullable();

            $table->boolean('is_demo')->default(true);

            $table->timestamps();

            $table->index(['flight_booking_id', 'refund_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_refunds');
    }
};
