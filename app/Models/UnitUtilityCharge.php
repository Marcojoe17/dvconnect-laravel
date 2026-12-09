<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class UnitUtilityCharge extends Model {
 protected $guarded=['id'];
 protected $casts=['period'=>'date','due_date'=>'date','water_cents'=>'integer','electricity_cents'=>'integer','total_cents'=>'integer','tenant_count'=>'integer','billing_readings'=>'array'];
 public function room(){return $this->belongsTo(Room::class);}
 public function bills(){return $this->hasMany(Bill::class);}
}
