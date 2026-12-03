<?php

namespace Database\Seeders;

use App\Models\MembershipPackage;
use Illuminate\Database\Seeder;

class PackageSeeder extends Seeder
{
    public function run(): void
    {
        $packages = [
            ['Basic Bulanan', 1, 250000, "Akses area gym\nLocker"],
            ['Plus 3 Bulan', 3, 650000, "Akses area gym\nLocker\nKelas grup (yoga, zumba)"],
            ['Premium Tahunan', 12, 2200000, "Akses area gym\nLocker\nKelas grup (yoga, zumba)\nKonsultasi trainer 1x per bulan"],
        ];

        foreach ($packages as [$name, $months, $price, $facilities]) {
            MembershipPackage::firstOrCreate(
                ['name' => $name],
                ['duration_months' => $months, 'price' => $price, 'facilities' => $facilities, 'is_active' => true]
            );
        }
    }
}
