<?php

namespace App\Services;

use App\Models\Checkin;
use App\Models\Membership;
use App\Models\User;
use Carbon\Carbon;

/**
 * Aturan check-in yang dipakai bersama oleh admin (manual / scan) dan member (mandiri):
 * membership harus aktif pada tanggal tersebut dan maksimal satu check-in per hari.
 */
class CheckinService
{
    /**
     * @return array{0: ?Membership, 1: ?string} [membership, pesan error]
     */
    public function check(User $member, Carbon $at, ?int $ignoreId = null, bool $self = false): array
    {
        $who = $self ? 'Kamu' : $member->name;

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

            return [null, "Check-in ditolak: {$who} {$why}."];
        }

        $duplicate = Checkin::where('user_id', $member->id)
            ->whereDate('checked_in_at', $at)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($duplicate) {
            return [null, $self ? 'Kamu sudah check-in hari ini.' : "{$member->name} sudah check-in pada tanggal tersebut."];
        }

        return [$membership, null];
    }

    /**
     * Validasi lalu simpan.
     * @return array{0: ?Checkin, 1: ?string} [checkin, pesan error]
     */
    public function record(User $member, string $source, ?int $recordedBy = null, ?Carbon $at = null, ?string $note = null): array
    {
        $at ??= now();
        [$membership, $error] = $this->check($member, $at, null, $source === 'self');
        if ($error) {
            return [null, $error];
        }

        $checkin = Checkin::create([
            'user_id' => $member->id,
            'membership_id' => $membership->id,
            'checked_in_at' => $at,
            'note' => $note,
            'source' => $source,
            'recorded_by' => $recordedBy,
        ]);

        return [$checkin, null];
    }
}
