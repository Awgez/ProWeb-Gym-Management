<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Checkin;
use App\Models\User;
use App\Services\CheckinService;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Check-in kunjungan member (khusus Admin).
 * Aturan: member harus punya membership aktif; satu check-in per hari.
 */
class CheckinController extends Controller
{
    public function __construct(private CheckinService $service)
    {
    }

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

        [$checkin, $error] = $this->service->record($member, 'admin', $request->user()->id, $at, $data['note'] ?? null);
        if ($error) {
            return back()->withInput()->with('error', $error);
        }

        return redirect()->route('checkins.index', ['date' => $at->toDateString()])
            ->with('success', "Check-in {$member->name} tercatat.");
    }

    /** Petugas memindai / mengetik kode QR milik member. */
    public function scan(Request $request)
    {
        $request->validate(['code' => ['required', 'string', 'max:40']], [
            'code.required' => 'Masukkan atau pindai kode member dulu.',
        ]);

        $member = User::findByCheckinCode($request->code);
        if (!$member) {
            return back()->with('error', 'Kode tidak valid atau sudah kedaluwarsa. Minta member membuka ulang halaman Check-in miliknya.');
        }

        [$checkin, $error] = $this->service->record($member, 'scan', $request->user()->id);
        if ($error) {
            return back()->with('error', $error);
        }

        return back()->with('success', "Check-in {$member->name} tercatat ({$checkin->membership->package->name}).");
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

    /** @return array{0: ?\App\Models\Membership, 1: ?string} */
    private function check(User $member, Carbon $at, ?int $ignoreId = null): array
    {
        return $this->service->check($member, $at, $ignoreId);
    }
}
