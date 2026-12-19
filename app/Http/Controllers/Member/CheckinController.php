<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Checkin;
use App\Services\CheckinService;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Check-in dari sisi member: kode QR pribadi, tombol check-in mandiri, dan riwayat kunjungan.
 */
class CheckinController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $today = Checkin::where('user_id', $user->id)->whereDate('checked_in_at', today())->first();

        // Streak: hari berturut-turut (hari ini boleh belum check-in)
        $days = Checkin::where('user_id', $user->id)->where('checked_in_at', '>=', today()->subDays(60))
            ->pluck('checked_in_at')->map(fn ($d) => $d->toDateString())->flip();
        $cursor = $days->has(today()->toDateString()) ? today() : today()->subDay();
        $streak = 0;
        while ($days->has($cursor->toDateString())) {
            $streak++;
            $cursor = $cursor->copy()->subDay();
        }

        return view('member.checkin.index', [
            'membership' => $user->usableMembership(),
            'today' => $today,
            'code' => $user->checkinCode(),
            'selfEnabled' => (bool) config('gym.self_checkin'),
            'history' => Checkin::with('membership.package')->where('user_id', $user->id)
                ->latest('checked_in_at')->paginate(8),
            'monthCount' => Checkin::where('user_id', $user->id)
                ->whereBetween('checked_in_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
            'totalCount' => Checkin::where('user_id', $user->id)->count(),
            'streak' => $streak,
        ]);
    }

    public function store(Request $request, CheckinService $service)
    {
        abort_unless(config('gym.self_checkin'), 403, 'Check-in mandiri dinonaktifkan. Silakan check-in di resepsionis.');

        [$checkin, $error] = $service->record($request->user(), 'self', $request->user()->id);
        if ($error) {
            return back()->with('error', $error);
        }

        return back()->with('success', 'Check-in berhasil pukul ' . $checkin->checked_in_at->format('H.i') . '. Selamat latihan!');
    }
}
