<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Membership extends Model
{
    protected $fillable = ['user_id', 'package_id', 'status', 'start_date', 'end_date', 'frozen_at'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'frozen_at' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(MembershipPackage::class, 'package_id')->withTrashed();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function checkins(): HasMany
    {
        return $this->hasMany(Checkin::class);
    }

    /**
     * Status yang ditampilkan ke user:
     * pending | upcoming | active | expiring | expired | frozen | cancelled
     */
    public function getDisplayStatusAttribute(): string
    {
        if (in_array($this->status, ['pending', 'frozen', 'cancelled'], true)) {
            return $this->status;
        }

        $today = today();

        if ($this->end_date->lt($today)) {
            return 'expired';
        }
        if ($this->start_date->gt($today)) {
            return 'upcoming';
        }
        if ($today->diffInDays($this->end_date) <= config('gym.expiring_days')) {
            return 'expiring';
        }

        return 'active';
    }

    public static function statusLabels(): array
    {
        return [
            'pending' => ['Menunggu pembayaran', 'warning'],
            'upcoming' => ['Belum dimulai', 'info'],
            'active' => ['Aktif', 'success'],
            'expiring' => ['Hampir habis', 'warning'],
            'expired' => ['Kedaluwarsa', 'danger'],
            'frozen' => ['Dibekukan', 'info'],
            'cancelled' => ['Dibatalkan', 'secondary'],
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusLabels()[$this->display_status][0];
    }

    public function getStatusColorAttribute(): string
    {
        return self::statusLabels()[$this->display_status][1];
    }

    /** Boleh dipakai untuk check-in / booking kelas? */
    public function isUsable(): bool
    {
        return in_array($this->display_status, ['active', 'expiring'], true);
    }

    public function canFreeze(): bool
    {
        return $this->isUsable();
    }

    public function canRenew(): bool
    {
        return in_array($this->display_status, ['active', 'expiring', 'expired', 'frozen'], true);
    }

    public function canCancel(): bool
    {
        return $this->status !== 'cancelled';
    }

    /**
     * Dipanggil saat pembayaran lunas. Tanggal berakhir dihitung otomatis:
     * mulai hari ini (atau sehari setelah membership aktif lain berakhir),
     * berakhir = mulai + durasi paket.
     */
    public function activate(): void
    {
        $latestEnd = static::where('user_id', $this->user_id)
            ->where('id', '!=', $this->id)
            ->whereIn('status', ['active', 'frozen'])
            ->whereDate('end_date', '>=', today())
            ->max('end_date');

        $start = $latestEnd ? Carbon::parse($latestEnd)->addDay() : today();
        $end = $start->copy()->addMonthsNoOverflow($this->package->duration_months);

        $this->update([
            'status' => 'active',
            'start_date' => $start,
            'end_date' => $end,
        ]);
    }

    /** Daftarkan member ke paket: membership pending + transaksi (invoice) pending. */
    public static function enroll(User $user, MembershipPackage $package, string $method = 'transfer'): Payment
    {
        $membership = static::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'status' => 'pending',
        ]);

        return Payment::createFor($membership->load('package'), $method);
    }

    public function freeze(): void
    {
        $this->update(['status' => 'frozen', 'frozen_at' => today()]);
    }

    /** Lepas freeze: masa aktif diperpanjang sebanyak hari yang dibekukan. */
    public function unfreeze(): void
    {
        $days = (int) $this->frozen_at->diffInDays(today());

        $this->update([
            'status' => 'active',
            'frozen_at' => null,
            'end_date' => $this->end_date->copy()->addDays($days),
        ]);
    }
}
