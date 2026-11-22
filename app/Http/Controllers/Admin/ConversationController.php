<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use Illuminate\Http\Request;
class ConversationController extends Controller {
    public function show(Conversation $conversation) { $conversation->setRelation('messages',$conversation->messages()->reorder('id','desc')->limit(100)->get()->reverse()->values()); return view('admin.messages.show',['conversation'=>$conversation->load('room')]); }
    public function feed(Request $r,Conversation $conversation) { $data=$r->validate(['after'=>['nullable','integer','min:0']]); return response()->json($conversation->messages()->where('id','>',$data['after']??0)->select('id','body','from_owner','created_at')->limit(100)->get())->header('Cache-Control','private, no-store'); }
    public function reply(Request $r,Conversation $conversation) {
        $data=$r->validate(['body'=>['required','string','max:5000']]);
        $conversation->messages()->create($data+['from_owner'=>true]);$conversation->touch();return back();
    }
}
