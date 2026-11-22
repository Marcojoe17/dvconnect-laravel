<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class AdminNotification extends Model
{
    protected $fillable = ['title', 'body', 'route_name', 'record_id'];
    public function readers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'admin_notification_reads')->withPivot('read_at');
    }
}
