<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'contact_number', 'emergency_contact', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_admin' => 'boolean',
            'account_setup_pending' => 'boolean',
            'password' => 'hashed',
        ];
    }


    public function tenancies(): HasMany
    {
        return $this->hasMany(Tenancy::class);
    }

    public function currentTenancy(): ?Tenancy
    {
        return $this->tenancies()->with('room')->active()
            ->latest('move_in_date')->latest('id')->first();
    }

    public function assignedTenancy(): ?Tenancy
    {
        return $this->currentTenancy() ?? $this->tenancies()->with('room')->whereNull('closed_at')
            ->whereDate('move_in_date', '>', today())->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', today()))
            ->orderBy('move_in_date')->first();
    }

    public function rentalApplications(): HasMany
    {
        return $this->hasMany(RentalApplication::class);
    }
}
