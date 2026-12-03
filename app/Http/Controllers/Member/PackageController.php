<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Models\MembershipPackage;
use Illuminate\Http\Request;

/**
 * Sisi member: katalog paket, beli paket, dan riwayat keanggotaan.
 */
class PackageController extends Controller
{
    public function index(Request $request)
    {
        return view('member.packages.index', [
            'packages' => MembershipPackage::offered()->orderBy('duration_months')->get(),
            'current' => $request->user()->currentMembership(),
        ]);
    }

    public function buy(Request $request, MembershipPackage $package)
    {
        $user = $request->user();

        if (!$package->is_active) {
            return back()->with('error', 'Paket ini sudah tidak ditawarkan.');
        }
        if ($user->memberships()->where('status', 'pending')->exists()) {
            return redirect()->route('payments.index')
                ->with('error', 'Selesaikan pembayaran yang masih menunggu sebelum membeli paket lain.');
        }

        $payment = Membership::enroll($user, $package);

        return redirect()->route('payments.show', $payment)
            ->with('success', 'Pesanan dibuat. Silakan transfer dan unggah bukti pembayaran.');
    }

    public function memberships(Request $request)
    {
        $user = $request->user();

        return view('member.memberships.index', [
            'current' => $user->currentMembership(),
            'memberships' => $user->memberships()->with('package')->latest()->paginate(10),
        ]);
    }
}
