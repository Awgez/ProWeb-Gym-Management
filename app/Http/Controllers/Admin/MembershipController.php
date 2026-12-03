<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Models\MembershipPackage;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Keanggotaan member (khusus Admin).
 */
class MembershipController extends Controller
{
    public function index(Request $request)
    {
        $today = today();
        $soon = today()->addDays(config('gym.expiring_days'));

        $memberships = Membership::with(['user', 'package'])
            ->when($request->search, function ($q, $search) {
                $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"));
            })
            ->when($request->status, function ($q, $status) use ($today, $soon) {
                match ($status) {
                    'active' => $q->where('status', 'active')->whereDate('start_date', '<=', $today)->whereDate('end_date', '>', $soon),
                    'expiring' => $q->where('status', 'active')->whereDate('end_date', '>=', $today)->whereDate('end_date', '<=', $soon),
                    'expired' => $q->where('status', 'active')->whereDate('end_date', '<', $today),
                    default => $q->where('status', $status),
                };
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.memberships.index', [
            'memberships' => $memberships,
            'statuses' => Membership::statusLabels(),
        ]);
    }

    public function create()
    {
        return view('admin.memberships.create', [
            'members' => User::where('role', 'member')->where('status', 'active')->orderBy('name')->get(),
            'packages' => MembershipPackage::offered()->orderBy('duration_months')->get(),
        ]);
    }

    /** Daftarkan member ke paket -> status pending sampai pembayaran diverifikasi. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'package_id' => ['required', 'exists:membership_packages,id'],
            'method' => ['required', 'in:' . implode(',', array_keys(Payment::METHODS))],
        ]);

        $member = User::where('role', 'member')->findOrFail($data['user_id']);
        $package = MembershipPackage::offered()->findOrFail($data['package_id']);

        if ($member->memberships()->where('status', 'pending')->exists()) {
            return back()->withInput()->with('error', 'Member ini masih punya keanggotaan yang menunggu pembayaran.');
        }

        $payment = Membership::enroll($member, $package, $data['method']);

        return redirect()->route('payments.show', $payment)
            ->with('success', "Member didaftarkan. Invoice {$payment->invoice_number} menunggu pembayaran.");
    }

    /** Perpanjang: buat keanggotaan baru + invoice; tanggal berakhir dihitung otomatis saat lunas. */
    public function renew(Membership $membership)
    {
        if (!$membership->canRenew()) {
            return back()->with('error', 'Keanggotaan ini tidak dapat diperpanjang.');
        }
        if ($membership->package->trashed() || !$membership->package->is_active) {
            return back()->with('error', 'Paket sudah tidak ditawarkan. Daftarkan member ke paket lain.');
        }
        if ($membership->user->memberships()->where('status', 'pending')->exists()) {
            return back()->with('error', 'Masih ada keanggotaan yang menunggu pembayaran.');
        }

        $payment = Membership::enroll($membership->user, $membership->package);

        return redirect()->route('payments.show', $payment)
            ->with('success', 'Perpanjangan dibuat. Masa aktif dihitung otomatis setelah pembayaran lunas.');
    }

    public function freeze(Membership $membership)
    {
        if (!$membership->canFreeze()) {
            return back()->with('error', 'Hanya keanggotaan aktif yang dapat dibekukan.');
        }

        $membership->freeze();

        return back()->with('success', 'Keanggotaan dibekukan.');
    }

    public function unfreeze(Membership $membership)
    {
        if ($membership->status !== 'frozen') {
            return back()->with('error', 'Keanggotaan ini tidak sedang dibekukan.');
        }

        $membership->unfreeze();

        return back()->with('success', 'Freeze dilepas. Masa aktif diperpanjang sesuai lama pembekuan.');
    }

    /** Batalkan keanggotaan (+ batalkan invoice yang belum lunas). */
    public function destroy(Membership $membership)
    {
        if (!$membership->canCancel()) {
            return back()->with('error', 'Keanggotaan sudah dibatalkan.');
        }

        $membership->payments()->whereIn('status', ['pending', 'rejected'])->update(['status' => 'cancelled']);
        $membership->update(['status' => 'cancelled', 'frozen_at' => null]);

        return back()->with('success', 'Keanggotaan dibatalkan.');
    }
}
