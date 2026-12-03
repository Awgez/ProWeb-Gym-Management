<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedTinyInteger('duration_months');   // 1 = bulanan, 3 = 3 bulan, 12 = tahunan
            $table->unsignedInteger('price');                 // rupiah
            $table->text('facilities')->nullable();           // satu fasilitas per baris
            $table->boolean('is_active')->default(true);      // masih ditawarkan atau tidak
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_packages');
    }
};
