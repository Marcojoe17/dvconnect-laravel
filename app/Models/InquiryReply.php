<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class InquiryReply extends Model
{
    protected $fillable = ['inquiry_id', 'user_id', 'body', 'emailed_at'];
    protected $casts = ['emailed_at' => 'datetime'];
}
