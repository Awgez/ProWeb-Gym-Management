<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    public const ROLES = ['admin', 'trainer', 'member'];
    public const STATUSES = ['active', 'inactive'];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status',
        'phone',
        'address',
        'profile_photo_path',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** Membership yang saat ini boleh dipakai (aktif / hampir habis), atau null. */
    public function usableMembership(): ?Membership
    {
        return $this->memberships()
            ->with('package')
            ->where('status', 'active')
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today())
            ->orderByDesc('end_date')
            ->first();
    }

    public function hasActiveMembership(): bool
    {
        return $this->usableMembership() !== null;
    }

    /** Membership yang paling relevan untuk ditampilkan di dashboard member. */
    public function currentMembership(): ?Membership
    {
        return $this->usableMembership()
            ?? $this->memberships()->with('package')->whereIn('status', ['frozen', 'pending'])->latest()->first()
            ?? $this->memberships()->with('package')->latest()->first();
    }

    /**
     * Kode check-in pribadi (dipakai sebagai isi QR). Berganti tiap hari supaya
     * tangkapan layar kemarin tidak bisa dipakai lagi.
     */
    public function checkinCode(?\Carbon\Carbon $date = null): string
    {
        $date ??= today();
        $sig = strtoupper(substr(hash_hmac('sha256', "checkin|{$this->id}|{$date->toDateString()}", config('app.key')), 0, 8));

        return "GYM-{$this->id}-{$sig}";
    }

    /** Cari member dari kode check-in hari ini; null jika tidak valid. */
    public static function findByCheckinCode(string $code): ?self
    {
        if (!preg_match('/^GYM-(\d+)-([A-F0-9]{8})$/', strtoupper(trim($code)), $m)) {
            return null;
        }
        $user = static::where('role', 'member')->find((int) $m[1]);

        return $user && hash_equals($user->checkinCode(), strtoupper(trim($code))) ? $user : null;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * URL foto profil, atau null jika belum upload (tampilkan inisial).
     */
    public function getProfilePhotoUrlAttribute(): ?string
    {
        return $this->profile_photo_path
            ? asset('storage/' . $this->profile_photo_path)
            : null;
    }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $first = mb_substr($parts[0] ?? '?', 0, 1);
        $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';

        return mb_strtoupper($first . $last);
    }
}
