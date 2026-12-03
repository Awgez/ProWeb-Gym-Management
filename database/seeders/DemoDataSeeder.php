<?php

namespace Database\Seeders;

use App\Models\Checkin;
use App\Models\ClassBooking;
use App\Models\GymClass;
use App\Models\Membership;
use App\Models\MembershipPackage;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Data contoh supaya dashboard & laporan tidak kosong saat presentasi.
 * Aman dijalankan ulang: dilewati kalau sudah ada transaksi.
 *   php artisan db:seed --class=DemoDataSeeder
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([UserSeeder::class, PackageSeeder::class]);

        if (Payment::exists()) {
            $this->command?->warn('Sudah ada data transaksi, seeder demo dilewati.');
            return;
        }

        mt_srand(7);
        $admin = User::where('email', 'admin@gym.com')->first();
        $packages = MembershipPackage::all()->keyBy('name');

        // [email, nama, paket, dibayar N hari lalu, kondisi]
        $plan = [
            ['member@gym.com', 'Gym Member', 'Plus 3 Bulan', 10, 'active'],
            ['rina@gym.com', 'Rina Wulandari', 'Basic Bulanan', 27, 'active'],      // hampir habis
            ['budi@gym.com', 'Budi Santoso', 'Premium Tahunan', 20, 'active'],
            ['sari@gym.com', 'Sari Putri', 'Basic Bulanan', 14, 'active'],
            ['andi@gym.com', 'Andi Pratama', 'Plus 3 Bulan', 6, 'active'],
            ['dewi@gym.com', 'Dewi Lestari', 'Basic Bulanan', 3, 'active'],
            ['eko@gym.com', 'Eko Saputra', 'Basic Bulanan', 45, 'active'],          // kedaluwarsa
            ['gita@gym.com', 'Gita Anjani', 'Basic Bulanan', 12, 'frozen'],
            ['fajar@gym.com', 'Fajar Nugroho', 'Plus 3 Bulan', 0, 'pending'],
        ];

        $members = [];
        foreach ($plan as [$email, $name, $pkgName, $daysAgo, $state]) {
            $user = User::firstOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => 'Member12345', 'role' => 'member', 'status' => 'active']
            );
            $members[] = $user;
            $package = $packages[$pkgName];

            $membership = Membership::create(['user_id' => $user->id, 'package_id' => $package->id, 'status' => 'pending']);
            $payment = Payment::createFor($membership->load('package'), mt_rand(0, 1) ? 'transfer' : 'qris');

            if ($state === 'pending') {
                continue;
            }

            $start = today()->subDays($daysAgo);
            $end = $start->copy()->addMonthsNoOverflow($package->duration_months);
            $payment->update([
                'status' => 'paid',
                'paid_at' => $start->copy()->setTime(mt_rand(8, 18), mt_rand(0, 59)),
                'verified_by' => $admin?->id,
                'created_at' => $start->copy()->subHours(2),
            ]);
            $payment->update(['invoice_number' => 'INV-' . $start->format('Ymd') . '-' . str_pad($payment->id, 4, '0', STR_PAD_LEFT)]);

            $membership->update([
                'status' => $state === 'frozen' ? 'frozen' : 'active',
                'start_date' => $start,
                'end_date' => $end,
                'frozen_at' => $state === 'frozen' ? today()->subDays(3) : null,
            ]);

            // Check-in harian (±60% hari) selama masa aktif
            $last = $state === 'frozen' ? today()->subDays(4) : min(today(), $end);
            for ($d = $start->copy(); $d->lte($last); $d->addDay()) {
                if (mt_rand(1, 100) <= 60) {
                    Checkin::create([
                        'user_id' => $user->id,
                        'membership_id' => $membership->id,
                        'checked_in_at' => $d->copy()->setTime(mt_rand(6, 20), mt_rand(0, 59)),
                        'recorded_by' => $admin?->id,
                    ]);
                }
            }
        }

        $this->seedClasses($members);
    }

    /** Kelas contoh + booking, hanya jika belum ada kelas (data Modul 3 tidak disentuh). */
    private function seedClasses(array $members): void
    {
        if (GymClass::exists()) {
            return;
        }

        $trainer = User::where('email', 'trainer@gym.com')->first();
        $classes = [
            ['Yoga Pagi', 'Yoga', 15], ['Zumba Sore', 'Zumba', 20], ['HIIT 30 Menit', 'Cardio', 12],
        ];

        foreach ($classes as $i => [$name, $category, $quota]) {
            $class = GymClass::create([
                'name' => $name, 'category' => $category, 'description' => "Kelas {$name} untuk semua level.",
                'trainer_id' => $trainer?->id, 'start_at' => now()->addDays($i + 1)->setTime(7 + $i * 4, 0),
                'end_at' => now()->addDays($i + 1)->setTime(8 + $i * 4, 0), 'quota' => $quota, 'status' => 'open',
            ]);

            foreach (array_slice($members, 0, 6 - $i * 2) as $member) {
                ClassBooking::create([
                    'gym_class_id' => $class->id, 'user_id' => $member->id,
                    'booking_code' => 'BK-' . strtoupper(Str::random(8)), 'status' => 'booked',
                    'booked_at' => now()->subDays(mt_rand(0, 14)),
                ]);
            }
        }
    }
}
