<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_bookings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('gym_class_id')
                ->constrained('gym_classes')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('booking_code')->unique();

            $table->enum('status', [
                'booked',
                'cancelled',
                'attended',
                'no_show'
            ])->default('booked');

            $table->dateTime('booked_at');

            $table->timestamps();

            $table->index(['gym_class_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_bookings');
    }
};
