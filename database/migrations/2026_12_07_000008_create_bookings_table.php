<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('field_id')->constrained()->restrictOnDelete();
            $table->foreignId('player_id')->constrained('users')->restrictOnDelete();
            $table->date('booking_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->dateTime('starts_at');                      // للمقارنة السريعة
            $table->dateTime('ends_at');
            $table->unsignedInteger('total_price');             // بالقروش
            $table->enum('status', ['pending', 'confirmed', 'cancelled', 'expired', 'completed'])
                  ->default('pending');
            $table->dateTime('expires_at')->nullable();         // للـ pending بس
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['field_id', 'starts_at', 'ends_at']);
            $table->index(['player_id', 'status']);
            $table->index(['status', 'expires_at']);            // للـ job بتاع الإكسباير
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
