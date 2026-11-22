<?php
namespace App\Http\Controllers;
use App\Models\{Conversation,Room,AdminNotification};
use Illuminate\Http\Request;
use Illuminate\Support\Str;
class ConversationController extends Controller {
    private function own(Request $r,string $publicId): Conversation {
        abort_unless(in_array($publicId,$r->session()->get('guest_conversations',[]),true),404);
        return Conversation::with('room')->where('public_id',$publicId)->firstOrFail();
    }
    public function create(Request $r) {
        $room=$r->filled('room')?Room::findOrFail($r->integer('room')):null;
        $threads=Conversation::whereIn('public_id',$r->session()->get('guest_conversations',[]))->latest()->get();
        return view('messages.create',compact('room','threads'));
    }
    public function store(Request $r) {
        $data=$r->validate(['guest_name'=>['required','string','max:120'],'guest_email'=>['required','email','max:190'],
            'room_id'=>['nullable','integer','exists:rooms,id'],'body'=>['required','string','max:5000']]);
        $thread=\Illuminate\Support\Facades\DB::transaction(function()use($data) {
            $thread=Conversation::create(collect($data)->except('body')->all()+['public_id'=>(string)Str::uuid()]);
            $thread->messages()->create(['body'=>$data['body'],'from_owner'=>false]);
            AdminNotification::create(['title'=>'New Message','body'=>$thread->guest_name.' started a conversation.','route_name'=>'admin.conversations.show','record_id'=>$thread->id]);
            return $thread;
        });
        $ids=$r->session()->get('guest_conversations',[]);$ids[]=$thread->public_id;$r->session()->put('guest_conversations',$ids);
        return redirect()->route('messages.show',$thread->public_id);
    }
    public function show(Request $r,string $publicId) { $conversation=$this->own($r,$publicId);$conversation->setRelation('messages',$conversation->messages()->reorder('id','desc')->limit(100)->get()->reverse()->values());return view('messages.show',compact('conversation')); }
    public function feed(Request $r,string $publicId) { $data=$r->validate(['after'=>['nullable','integer','min:0']]); return response()->json($this->own($r,$publicId)->messages()->where('id','>',$data['after']??0)->select('id','body','from_owner','created_at')->limit(100)->get())->header('Cache-Control','private, no-store'); }
    public function reply(Request $r,string $publicId) {
        $thread=$this->own($r,$publicId);$data=$r->validate(['body'=>['required','string','max:5000']]);
        $thread->messages()->create($data+['from_owner'=>false]);$thread->touch();return back();
    }
}
