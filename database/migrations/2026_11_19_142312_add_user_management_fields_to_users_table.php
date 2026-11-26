
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('member')->index();
            $table->string('status', 20)->default('active')->index();

            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->string('profile_photo_path')->nullable();

            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropIndex(['role']);
            $table->dropIndex(['status']);

            $table->dropColumn([
                'role',
                'status',
                'phone',
                'address',
                'profile_photo_path',
            ]);
        });
    }
};
