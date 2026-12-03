<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('package_id')->constrained('membership_packages');

            // pending = menunggu pembayaran lunas | active | frozen | cancelled
            // (aktif / hampir habis / kedaluwarsa dihitung dari end_date, tidak disimpan)
            $table->string('status', 20)->default('pending')->index();

            $table->date('start_date')->nullable();   // diisi saat pembayaran lunas
            $table->date('end_date')->nullable();     // dihitung otomatis dari durasi paket
            $table->date('frozen_at')->nullable();    // tanggal mulai freeze
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('memberships');
    }
};
