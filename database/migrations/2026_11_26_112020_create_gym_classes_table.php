<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gym_classes', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('category');
            $table->text('description')->nullable();

            $table->foreignId('trainer_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->dateTime('start_at');
            $table->dateTime('end_at');

            $table->unsignedInteger('quota');
            $table->string('photo')->nullable();

            $table->enum('status', ['open', 'closed'])
                ->default('open');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gym_classes');
    }
};
