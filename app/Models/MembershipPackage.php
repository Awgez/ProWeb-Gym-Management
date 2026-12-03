<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MembershipPackage extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'duration_months', 'price', 'facilities', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class, 'package_id');
    }

    public function getDurationLabelAttribute(): string
    {
        return match ((int) $this->duration_months) {
            1 => 'Bulanan',
            3 => '3 Bulan',
            12 => 'Tahunan',
            default => $this->duration_months . ' Bulan',
        };
    }

    /** Fasilitas sebagai array (satu per baris). */
    public function getFacilityListAttribute(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->facilities))));
    }

    public function scopeOffered($query)
    {
        return $query->where('is_active', true);
    }
}
