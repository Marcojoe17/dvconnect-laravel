<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    public const TYPES = ['utilities'=>'Water & Electricity', 'water' => 'Water (legacy)', 'electricity' => 'Electricity (legacy)', 'other' => 'Other Expense'];
    protected $fillable = ['type', 'billing_month', 'incurred_on', 'description', 'amount_cents', 'note', 'water_cents', 'electricity_cents', 'category_label'];
    public function getCategoryNameAttribute(): string { return $this->category_label ?: (self::TYPES[$this->type] ?? $this->type); }
    protected $casts = ['billing_month' => 'date', 'incurred_on' => 'date', 'amount_cents' => 'integer'];
}
