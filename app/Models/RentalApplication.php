<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalApplication extends Model
{
    protected $fillable = [
        'user_id', 'room_id', 'full_name', 'email', 'contact_number',
        'emergency_contact', 'move_in_date', 'valid_id_path', 'message', 'status', 'identity_verified_at', 'reviewed_by', 'reviewed_at',
    ];

    protected $casts = ['move_in_date' => 'date', 'identity_verified_at' => 'datetime', 'reviewed_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
