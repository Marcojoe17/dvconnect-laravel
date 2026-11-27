<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    public const TYPES = [
        'single' => 'Single Unit',
        'shared' => 'Shared Unit',
        'family' => 'Family Unit',
    ];

    public const AMENITIES = ['Bed', 'Drawers', 'Chairs', 'Tables', 'Aircon', 'Electric Fan', 'Closet', 'Private Bathroom', 'Kitchen', 'Wi-Fi', 'Parking'];

    public function getNameAttribute($value): string { return $this->unit_number ? 'Unit '.$this->unit_number : preg_replace('/^Room\b/i', 'Unit', (string)$value); }
    public function getAvailableSlotsAttribute(): int { return \App\Support\UnitCapacity::remaining($this); }
    public function utilityCharges() { return $this->hasMany(UnitUtilityCharge::class); }
    public function getLatestUtilityAttribute() { return $this->utilityCharges()->latest('period')->first(); }

    protected $fillable = [
        'unit_number', 'name', 'type', 'price', 'capacity', 'size_sqm',
        'status', 'amenities', 'description', 'photo', 'photos', 'bedroom_count',
    ];

    protected $casts = ['amenities' => 'array', 'photos' => 'array'];

    public function tenancies(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Tenancy::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }

    public function getIsAvailableAttribute(): bool
    {
        return $this->status === 'available' && \App\Support\UnitCapacity::remaining($this) > 0;
    }

    public function getAvailabilityStatusAttribute(): string
    {
        return $this->status === 'occupied' ? 'occupied' : ($this->is_available ? 'available' : 'reserved');
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', 'available');
    }
}
