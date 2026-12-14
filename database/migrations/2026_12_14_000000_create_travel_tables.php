<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->string('mode');
            $table->string('origin');
            $table->string('destination');
            $table->date('departure_date');
            $table->dateTime('departure_utc');
            $table->dateTime('arrival_utc');
            $table->integer('fare_paise');
            $table->integer('available');
            $table->unique(['mode', 'origin', 'destination', 'departure_date']);
        });
        Schema::create('bookings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('trip_id')->constrained();
            $table->string('token_hash');
            $table->text('passengers');
            $table->integer('total_paise');
            $table->timestamp('created_at');
            $table->timestamp('cancelled_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('trips');
    }
};
