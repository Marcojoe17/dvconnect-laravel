<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    public const TYPES = ['water' => 'Water Bill', 'electricity' => 'Electricity Bill', 'other' => 'Other Expense'];
    protected $fillable = ['type', 'billing_month', 'incurred_on', 'description', 'amount_cents', 'note'];
    protected $casts = ['billing_month' => 'date', 'incurred_on' => 'date', 'amount_cents' => 'integer'];
}
