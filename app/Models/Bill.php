<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bill extends Model
{
    protected $fillable = ['tenancy_id', 'type', 'title', 'period', 'due_date', 'amount_cents', 'unit_utility_charge_id', 'water_cents', 'electricity_cents', 'rental_cents', 'advance_cents', 'billing_details', 'monthly_key'];
    protected $casts = ['period' => 'date', 'due_date' => 'date', 'amount_cents' => 'integer', 'rental_cents' => 'integer', 'advance_cents' => 'integer', 'water_cents' => 'integer', 'electricity_cents' => 'integer', 'billing_details' => 'array'];

    public function getRentalDueCentsAttribute(): int
    {
        return $this->type === 'combined' ? (int) $this->rental_cents : ($this->type === 'rent' ? $this->amount_cents : 0);
    }
    public function getRentalPaidCentsAttribute(): int
    {
        if ($this->type === 'combined') return (int) $this->advance_cents + min(max(0, $this->rental_cents - $this->advance_cents), $this->paid_cents);
        return $this->type === 'rent' ? $this->paid_cents : 0;
    }
    public function getRentalBalanceCentsAttribute(): int { return max(0, $this->rental_due_cents - $this->rental_paid_cents); }

    public function tenancy(): BelongsTo { return $this->belongsTo(Tenancy::class); }
    public function payments(): HasMany { return $this->hasMany(Payment::class); }
    public function getPaidCentsAttribute(): int
    {
        return (int) $this->payments->where('status', 'confirmed')->sum('amount_cents');
    }
    public function getBalanceCentsAttribute(): int { return max(0, $this->amount_cents - $this->paid_cents); }
    public function getHasPendingAttribute(): bool { return $this->payments->contains('status', 'pending'); }
    public function getStatusAttribute(): string
    {
        if ($this->balance_cents === 0) { return 'paid'; }
        if ($this->has_pending) { return 'pending review'; }
        return $this->due_date->isBefore(today()) ? 'overdue' : 'unpaid';
    }
}
