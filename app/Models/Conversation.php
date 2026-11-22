<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Conversation extends Model {
    protected $guarded = ['id'];
    public function messages() { return $this->hasMany(ConversationMessage::class)->orderBy('id'); }
    public function room() { return $this->belongsTo(Room::class); }
}
