<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            PackageSeeder::class,
        ]);

        // Data contoh (transaksi, check-in, booking) untuk presentasi:
        //   php artisan db:seed --class=DemoDataSeeder
    }
}
