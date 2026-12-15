<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('destination_searches', function (Blueprint $table) {
            $table->string('destination', 64)->primary();
            $table->unsignedBigInteger('hits')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('destination_searches');
    }
};
