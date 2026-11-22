<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ReservationMember extends Model {
 protected $guarded=['id'];
 protected $casts=['position'=>'integer'];
 public function reservation(){return $this->belongsTo(Reservation::class);}
 public function tenant(){return $this->belongsTo(User::class,'tenant_id');}
 public function tenancy(){return $this->belongsTo(Tenancy::class);}
 public function invitation(){return $this->hasOne(TenantInvitation::class);}
}
