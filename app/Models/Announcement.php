<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $fillable = ['room_id', 'title', 'body', 'published_at', 'bill_types'];
    protected $casts = ['published_at' => 'datetime', 'bill_types' => 'array'];
}
