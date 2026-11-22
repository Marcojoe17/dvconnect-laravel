<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $fillable = ['boarding_house_name','gcash_number','gcash_name','downpayment_cents'];
}
