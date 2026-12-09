<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Services\ConversationInbox;
use Illuminate\Http\Request;
class ConversationController extends Controller {
 public function show(Request $r,Conversation $conversation){
  ConversationInbox::visible($conversation->id,$r->user()->id);
  $conversation->setRelation('messages',$conversation->messages()->reorder('id','desc')->limit(100)->get()->reverse()->values());
  $threads=ConversationInbox::forAdmin($r->user()->id)->with('room')->withCount('messages')->latest('updated_at')->limit(30)->get();
  return view('admin.messages.show',['conversation'=>$conversation->load('room'),'threads'=>$threads]);
 }
 public function feed(Request $r,Conversation $conversation){
  ConversationInbox::visible($conversation->id,$r->user()->id);
  $d=$r->validate(['after'=>['nullable','integer','min:0']]);
  return response()->json($conversation->messages()->where('id','>',$d['after']??0)->select('id','body','from_owner','created_at')->limit(100)->get())->header('Cache-Control','private, no-store');
 }
 public function reply(Request $r,Conversation $conversation){
  ConversationInbox::visible($conversation->id,$r->user()->id);
  $d=$r->validate(['body'=>['required','string','max:5000']]);
  $message=\Illuminate\Support\Facades\DB::transaction(function()use($conversation,$d){
   $record=Conversation::whereKey($conversation->id)->lockForUpdate()->firstOrFail();
   $message=$record->messages()->create($d+['from_owner'=>true]);$record->touch();ConversationInbox::restoreOnNewMessage($record->id);return $message;
  });
  if($r->expectsJson())return response()->json($message->only(['id','body','from_owner','created_at']),201)->header('Cache-Control','private, no-store');
  return redirect()->route('admin.conversations.show',$conversation)->with('status','Reply sent.');
 }
 public function destroy(Request $r,Conversation $conversation){
  ConversationInbox::archive($conversation,$r->user()->id);
  return redirect()->route('admin.inquiries.index')->with('status','Conversation removed from your inbox. The tenant or guest keeps their messages. A new message will bring it back.');
 }
}
