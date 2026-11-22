<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class TenantInvitation extends Model {
    protected $guarded = ['id'];
    protected $hidden = ['token_hash'];
    protected $casts = ['expires_at'=>'datetime','sent_at'=>'datetime','used_at'=>'datetime'];
    public function member() { return $this->belongsTo(ReservationMember::class,'reservation_member_id'); }
    public function user() { return $this->belongsTo(User::class); }
    public function reservation() { return $this->belongsTo(Reservation::class); }
}
