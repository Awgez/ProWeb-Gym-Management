<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Checkin;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Check-in kunjungan member (khusus Admin).
 * Aturan: member harus punya membership aktif; satu check-in per hari.
 */
class CheckinController extends Controller
{
    public function index(Request $request)
    {
        $date = $request->filled('date') ? Carbon::parse($request->date) : today();

        $checkins = Checkin::with(['member', 'membership.package', 'recorder'])
            ->whereDate('checked_in_at', $date)
            ->when($request->search, fn ($q, $s) => $q->whereHas('member', fn ($m) => $m->where('name', 'like', "%{$s}%")))
            ->latest('checked_in_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.checkins.index', [
            'checkins' => $checkins,
            'date' => $date,
            'members' => $this->members(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $member = User::where('role', 'member')->findOrFail($data['user_id']);
        $at = isset($data['checked_in_at']) ? Carbon::parse($data['checked_in_at']) : now();

        [$membership, $error] = $this->check($member, $at);
        if ($error) {
            return back()->withInput()->with('error', $error);
        }

        Checkin::create([
            'user_id' => $member->id,
            'membership_id' => $membership->id,
            'checked_in_at' => $at,
            'note' => $data['note'] ?? null,
            'recorded_by' => $request->user()->id,
        ]);

        return redirect()->route('checkins.index', ['date' => $at->toDateString()])
            ->with('success', "Check-in {$member->name} tercatat.");
    }

    public function edit(Checkin $checkin)
    {
        return view('admin.checkins.edit', ['checkin' => $checkin, 'members' => $this->members()]);
    }

    /** Koreksi data check-in yang salah (member / waktu / catatan). */
    public function update(Request $request, Checkin $checkin)
    {
        $data = $this->validated($request);
        $member = User::where('role', 'member')->findOrFail($data['user_id']);
        $at = Carbon::parse($data['checked_in_at'] ?? $checkin->checked_in_at);

        [$membership, $error] = $this->check($member, $at, $checkin->id);
        if ($error) {
            return back()->withInput()->with('error', $error);
        }

        $checkin->update([
            'user_id' => $member->id,
            'membership_id' => $membership->id,
            'checked_in_at' => $at,
            'note' => $data['note'] ?? null,
        ]);

        return redirect()->route('checkins.index', ['date' => $at->toDateString()])
            ->with('success', 'Check-in diperbarui.');
    }

    public function destroy(Checkin $checkin)
    {
        $date = $checkin->checked_in_at->toDateString();
        $checkin->delete();

        return redirect()->route('checkins.index', ['date' => $date])
            ->with('success', 'Data check-in dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'checked_in_at' => ['nullable', 'date', 'before_or_equal:now'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
    }

    private function members()
    {
        return User::where('role', 'member')->where('status', 'active')->orderBy('name')->get();
    }

    /**
     * Cek otomatis keaktifan membership.
     * @return array{0: ?\App\Models\Membership, 1: ?string} [membership, pesan error]
     */
    private function check(User $member, Carbon $at, ?int $ignoreId = null): array
    {
        $membership = $member->memberships()
            ->with('package')
            ->where('status', 'active')
            ->whereDate('start_date', '<=', $at)
            ->whereDate('end_date', '>=', $at)
            ->orderByDesc('end_date')
            ->first();

        if (!$membership) {
            $latest = $member->memberships()->latest()->first();
            $why = match (true) {
                !$latest => 'belum punya membership',
                $latest->status === 'pending' => 'membership masih menunggu pembayaran',
                $latest->status === 'frozen' => 'membership sedang dibekukan',
                $latest->status === 'cancelled' => 'membership dibatalkan',
                default => 'membership sudah kedaluwarsa',
            };

            return [null, "Check-in ditolak: {$member->name} {$why}."];
        }

        $duplicate = Checkin::where('user_id', $member->id)
            ->whereDate('checked_in_at', $at)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($duplicate) {
            return [null, "{$member->name} sudah check-in pada tanggal tersebut."];
        }

        return [$membership, null];
    }
}
