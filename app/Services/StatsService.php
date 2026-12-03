<?php

namespace App\Services;

use App\Models\Checkin;
use App\Models\GymClass;
use App\Models\Membership;
use App\Models\Payment;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

/**
 * Semua angka dashboard & laporan dihitung di sini (satu tempat, mudah dijelaskan).
 * Periode selalu inklusif: dari awal hari $from sampai akhir hari $to.
 */
class StatsService
{
    /** Ringkasan untuk kartu di dashboard (kondisi saat ini). */
    public function tiles(): array
    {
        return [
            'active_members' => Membership::where('status', 'active')
                ->whereDate('start_date', '<=', today())
                ->whereDate('end_date', '>=', today())
                ->distinct('user_id')->count('user_id'),
            'classes_this_week' => GymClass::whereBetween('start_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            'checkins_today' => Checkin::whereDate('checked_in_at', today())->count(),
            'pending_payments' => Payment::where('status', 'pending')->count(),
        ];
    }

    /** Ringkasan periode (dipakai laporan). */
    public function summary(Carbon $from, Carbon $to): array
    {
        [$start, $end] = $this->range($from, $to);

        $paid = Payment::where('status', 'paid')->whereBetween('paid_at', [$start, $end]);
        $visits = Checkin::whereBetween('checked_in_at', [$start, $end]);

        return [
            'revenue' => (int) (clone $paid)->sum('amount'),
            'transactions' => (clone $paid)->count(),
            'visits' => (clone $visits)->count(),
            'unique_visitors' => (clone $visits)->distinct('user_id')->count('user_id'),
        ];
    }

    /**
     * Data per hari untuk grafik & tabel laporan.
     * @return array<int, array{date:string,label:string,revenue:int,transactions:int,visits:int}>
     */
    public function daily(Carbon $from, Carbon $to): array
    {
        [$start, $end] = $this->range($from, $to);

        $revenue = Payment::where('status', 'paid')
            ->whereBetween('paid_at', [$start, $end])
            ->selectRaw('DATE(paid_at) as d, SUM(amount) as total, COUNT(*) as n')
            ->groupBy('d')->get()->keyBy('d');

        $visits = Checkin::whereBetween('checked_in_at', [$start, $end])
            ->selectRaw('DATE(checked_in_at) as d, COUNT(*) as n')
            ->groupBy('d')->get()->keyBy('d');

        $rows = [];
        foreach (CarbonPeriod::create($from->copy()->startOfDay(), $to->copy()->startOfDay()) as $day) {
            $key = $day->format('Y-m-d');
            $rows[] = [
                'date' => $key,
                'label' => $day->format('d/m'),
                'revenue' => (int) ($revenue[$key]->total ?? 0),
                'transactions' => (int) ($revenue[$key]->n ?? 0),
                'visits' => (int) ($visits[$key]->n ?? 0),
            ];
        }

        return $rows;
    }

    /** Paket terlaris (berdasarkan jumlah pembayaran lunas). */
    public function topPackages(Carbon $from, Carbon $to, int $limit = 5): array
    {
        [$start, $end] = $this->range($from, $to);

        return DB::table('payments')
            ->join('memberships', 'payments.membership_id', '=', 'memberships.id')
            ->join('membership_packages', 'memberships.package_id', '=', 'membership_packages.id')
            ->where('payments.status', 'paid')
            ->whereBetween('payments.paid_at', [$start, $end])
            ->groupBy('membership_packages.id', 'membership_packages.name')
            ->selectRaw('membership_packages.name as name, COUNT(*) as total, SUM(payments.amount) as revenue')
            ->orderByDesc('total')->limit($limit)->get()
            ->map(fn ($r) => ['name' => $r->name, 'total' => (int) $r->total, 'revenue' => (int) $r->revenue])
            ->all();
    }

    /** Kelas terpopuler (berdasarkan jumlah booking, tidak termasuk yang dibatalkan). */
    public function popularClasses(Carbon $from, Carbon $to, int $limit = 5): array
    {
        [$start, $end] = $this->range($from, $to);

        return DB::table('class_bookings')
            ->join('gym_classes', 'class_bookings.gym_class_id', '=', 'gym_classes.id')
            ->whereIn('class_bookings.status', ['booked', 'attended'])
            ->whereBetween('class_bookings.booked_at', [$start, $end])
            ->groupBy('gym_classes.id', 'gym_classes.name')
            ->selectRaw('gym_classes.name as name, COUNT(*) as total')
            ->orderByDesc('total')->limit($limit)->get()
            ->map(fn ($r) => ['name' => $r->name, 'total' => (int) $r->total])
            ->all();
    }

    /** Paket data lengkap untuk satu periode (dashboard, halaman laporan, dan snapshot laporan). */
    public function report(Carbon $from, Carbon $to): array
    {
        return [
            'summary' => $this->summary($from, $to),
            'daily' => $this->daily($from, $to),
            'top_packages' => $this->topPackages($from, $to),
            'popular_classes' => $this->popularClasses($from, $to),
        ];
    }

    private function range(Carbon $from, Carbon $to): array
    {
        return [$from->copy()->startOfDay(), $to->copy()->endOfDay()];
    }
}
