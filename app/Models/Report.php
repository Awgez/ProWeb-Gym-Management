<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    protected $fillable = ['type', 'period_start', 'period_end', 'data', 'created_by', 'expires_at'];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'expires_at' => 'datetime',
            'data' => 'array',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->type === 'revenue' ? 'Pendapatan' : 'Kunjungan';
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }
}
