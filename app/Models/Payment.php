<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Payment extends Model
{
    public const METHODS = [
        'transfer' => 'Transfer Bank',
        'qris' => 'QRIS',
        'cash' => 'Tunai',
    ];

    public const STATUSES = [
        'pending' => ['Menunggu verifikasi', 'warning'],
        'paid' => ['Lunas', 'success'],
        'rejected' => ['Ditolak', 'danger'],
        'cancelled' => ['Dibatalkan', 'secondary'],
    ];

    protected $fillable = [
        'invoice_number', 'membership_id', 'user_id', 'amount', 'method',
        'status', 'proof_path', 'note', 'paid_at', 'verified_by',
    ];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime'];
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /** Buat transaksi baru + nomor invoice otomatis (INV-YYYYMMDD-ID). */
    public static function createFor(Membership $membership, string $method = 'transfer'): self
    {
        $payment = static::create([
            'membership_id' => $membership->id,
            'user_id' => $membership->user_id,
            'amount' => $membership->package->price,
            'method' => $method,
            'status' => 'pending',
        ]);

        $payment->update([
            'invoice_number' => 'INV-' . now()->format('Ymd') . '-' . str_pad($payment->id, 4, '0', STR_PAD_LEFT),
        ]);

        return $payment;
    }

    public function getMethodLabelAttribute(): string
    {
        return self::METHODS[$this->method] ?? $this->method;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public function getStatusColorAttribute(): string
    {
        return self::STATUSES[$this->status][1] ?? 'secondary';
    }

    public function getProofUrlAttribute(): ?string
    {
        return $this->proof_path ? Storage::disk('public')->url($this->proof_path) : null;
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['pending', 'rejected'], true);
    }
}
