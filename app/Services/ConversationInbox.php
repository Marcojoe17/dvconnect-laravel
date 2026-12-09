<?php
namespace App\Services;
use App\Models\Conversation;
use Illuminate\Support\Facades\DB;
class ConversationInbox {
 public static function forAdmin(int $adminId){
  return Conversation::query()->whereNotExists(fn($q)=>$q->selectRaw('1')->from('conversation_archives')->whereColumn('conversation_archives.conversation_id','conversations.id')->where('conversation_archives.user_id',$adminId));
 }
 public static function visible(int $conversationId,int $adminId):void{abort_unless(self::forAdmin($adminId)->whereKey($conversationId)->exists(),404);}
 public static function archive(Conversation $conversation,int $adminId):void {
  DB::transaction(function()use($conversation,$adminId){
   Conversation::whereKey($conversation->id)->lockForUpdate()->firstOrFail();
   DB::table('conversation_archives')->updateOrInsert(['conversation_id'=>$conversation->id,'user_id'=>$adminId],['archived_at'=>now()]);
  },3);
 }
 public static function restoreOnNewMessage(int $conversationId):void{DB::table('conversation_archives')->where('conversation_id',$conversationId)->delete();}
}
