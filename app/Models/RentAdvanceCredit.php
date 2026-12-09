<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class RentAdvanceCredit extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['amount_cents' => 'integer', 'remaining_cents' => 'integer'];
    public function tenancy() { return $this->belongsTo(Tenancy::class); }
    public function payment() { return $this->belongsTo(Payment::class); }
}
