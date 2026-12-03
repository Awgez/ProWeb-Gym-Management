<?php

namespace App\Http\Controllers;

use App\Services\StatsService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, StatsService $stats)
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            $from = today()->subDays(29);
            $to = today();
            $data = $stats->report($from, $to);

            return view('dashboard', [
                'tiles' => $stats->tiles(),
                'daily' => $data['daily'],
                'topPackages' => $data['top_packages'],
                'popularClasses' => $data['popular_classes'],
            ]);
        }

        return view('dashboard', [
            'current' => $user->role === 'member' ? $user->currentMembership() : null,
            'openPayments' => $user->role === 'member'
                ? $user->payments()->whereIn('status', ['pending', 'rejected'])->count()
                : 0,
        ]);
    }
}
