<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Reservation extends Model {
    protected $guarded = ['id'];
    protected $casts = ['move_in_date'=>'date','submitted_at'=>'datetime','confirmed_at'=>'datetime','downpayment_cents'=>'integer','occupant_count'=>'integer','security_deposit_cents'=>'integer','rent_advance_cents'=>'integer'];
    public function members() { return $this->hasMany(ReservationMember::class)->orderBy('position'); }
    public function invitations() { return $this->hasMany(TenantInvitation::class); }
    public function room() { return $this->belongsTo(Room::class); }
    public function tenant() { return $this->belongsTo(User::class, 'tenant_id'); }
    public function tenancy() { return $this->belongsTo(Tenancy::class); }
    public function invitation() { return $this->hasOne(TenantInvitation::class); }
}
