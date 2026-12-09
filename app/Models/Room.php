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
        'commercial' => 'Commercial Space',
    ];

    public const AMENITIES = ['Bed', 'Drawers', 'Chairs', 'Tables', 'Aircon', 'Electric Fan', 'Closet', 'Private Bathroom', 'Kitchen', 'Wi-Fi', 'Parking'];

    public function getIsCommercialAttribute(): bool { return $this->type === 'commercial'; }
    public function getDownpaymentCentsAttribute(): int { return \App\Support\HousePolicy::downpayment($this); }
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

    private function openAssignments()
    {
        return $this->tenancies()->whereNull('closed_at')
            ->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', today()));
    }

    public function getIsAvailableAttribute(): bool
    {
        // An occupied database flag is also set after the first shared-unit assignment.
        // Keep manually blocked empty units closed, but allow remaining shared slots.
        return $this->available_slots > 0
            && ($this->status === 'available' || $this->openAssignments()->exists());
    }

    public function getAvailabilityStatusAttribute(): string
    {
        // Scheduled assignments also reserve slots, as in UnitCapacity::remaining().
        $hasAssignments = $this->openAssignments()->exists();
        if ($hasAssignments) {
            return $this->available_slots > 0 ? 'partially_occupied' : 'occupied';
        }
        return $this->status === 'occupied' ? 'occupied' : ($this->is_available ? 'available' : 'reserved');
    }

    public function getAvailabilityLabelAttribute(): string
    {
        return $this->availability_status === 'partially_occupied'
            ? 'Partially Occupied' : ($this->availability_status === 'occupied' ? 'Fully Occupied' : ucfirst($this->availability_status));
    }

    public function getAvailabilityBadgeClassAttribute(): string
    {
        return $this->availability_status === 'partially_occupied'
            ? 'badge-partial' : ($this->is_available ? 'badge-ok' : 'badge-bad');
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->where('status', 'available')->orWhereHas('tenancies', fn ($t) => $t->whereNull('closed_at')
            ->where(fn ($dates) => $dates->whereNull('end_date')->orWhereDate('end_date', '>=', today()))));
    }
}
