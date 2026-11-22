<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceRequest extends Model
{
    public const ISSUE_TYPES = ['Plumbing', 'Electrical', 'Water Leak', 'Broken Light', 'Wi-Fi Issue', 'Furniture', 'Other'];
    protected $fillable = ['tenancy_id', 'issue_type', 'subject', 'description', 'photo_path', 'status', 'resolved_on'];
    protected $casts = ['resolved_on' => 'date'];
    public function tenancy(): BelongsTo { return $this->belongsTo(Tenancy::class); }
}
