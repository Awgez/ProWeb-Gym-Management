<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Services\StatsService;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Laporan pendapatan / kunjungan untuk periode tertentu (khusus Admin).
 */
class ReportController extends Controller
{
    public function index(Request $request, StatsService $stats)
    {
        [$from, $to] = $this->period($request);
        $data = $stats->report($from, $to);

        return view('admin.reports.index', [
            'from' => $from,
            'to' => $to,
            'summary' => $data['summary'],
            'daily' => $data['daily'],
            'topPackages' => $data['top_packages'],
            'popularClasses' => $data['popular_classes'],
            'reports' => Report::with('creator')->latest()->get(),
        ]);
    }

    /** Simpan snapshot laporan agar angkanya tidak berubah lagi. */
    public function store(Request $request, StatsService $stats)
    {
        $request->validate(['type' => ['required', 'in:revenue,visits']]);
        [$from, $to] = $this->period($request);

        Report::create([
            'type' => $request->type,
            'period_start' => $from,
            'period_end' => $to,
            'data' => $stats->report($from, $to),
            'created_by' => $request->user()->id,
            'expires_at' => now()->addDays(config('gym.report_retention_days')),
        ]);

        return redirect()->route('reports.index', ['from' => $from->toDateString(), 'to' => $to->toDateString()])
            ->with('success', 'Laporan disimpan.');
    }

    public function show(Report $report)
    {
        return view('admin.reports.show', compact('report'));
    }

    public function destroy(Report $report)
    {
        $report->delete();

        return back()->with('success', 'Laporan dihapus.');
    }

    /** Hapus semua laporan tersimpan yang sudah kedaluwarsa. */
    public function purge()
    {
        $count = Report::where('expires_at', '<', now())->delete();

        return back()->with('success', $count ? "{$count} laporan kedaluwarsa dihapus." : 'Tidak ada laporan yang kedaluwarsa.');
    }

    private function period(Request $request): array
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $to = $request->filled('to') ? Carbon::parse($request->to) : today();
        $from = $request->filled('from') ? Carbon::parse($request->from) : $to->copy()->subDays(29);

        // batasi maksimal 1 tahun supaya halaman tetap ringan
        if ($from->diffInDays($to) > 366) {
            $from = $to->copy()->subDays(366);
        }

        return [$from->startOfDay(), $to->startOfDay()];
    }
}
