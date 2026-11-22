<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenancy extends Model
{
    protected $fillable = ['user_id', 'room_id', 'move_in_date', 'end_date', 'monthly_rent_cents', 'rental_application_id', 'closed_at'];
    protected $casts = ['move_in_date' => 'date', 'end_date' => 'date', 'monthly_rent_cents' => 'integer', 'closed_at' => 'datetime'];


    public function scopeActive($query)
    {
        return $query->whereNull('closed_at')->whereDate('move_in_date', '<=', today())
            ->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', today()));
    }

    public function getOccupancyStatusAttribute(): string
    {
        if ($this->closed_at) { return $this->move_in_date->isAfter(today()) ? 'cancelled' : 'ended'; }
        if ($this->end_date && $this->end_date->isBefore(today())) { return 'ended'; }
        return $this->move_in_date->isAfter(today()) ? 'scheduled' : 'active';
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function room(): BelongsTo { return $this->belongsTo(Room::class); }
    public function bills(): HasMany { return $this->hasMany(Bill::class); }
    public function maintenanceRequests(): HasMany { return $this->hasMany(MaintenanceRequest::class); }
}
