<?php
namespace App\Http\Controllers;
use App\Models\{Conversation,Room,AdminNotification};
use Illuminate\Http\Request;
use Illuminate\Support\Str;
class ConversationController extends Controller {
    private function own(Request $r,string $publicId): Conversation {
        return Conversation::with('room')->where('public_id',$publicId)->where(function($q)use($r){$q->where(fn($guest)=>$guest->whereNull('user_id')->whereIn('public_id',$r->session()->get('guest_conversations',[])));if($r->user()&&!$r->user()->is_admin)$q->orWhere('user_id',$r->user()->id);})->firstOrFail();
    }
    public function create(Request $r) {
        $room=$r->filled('room')?Room::findOrFail($r->integer('room')):null;
        $threads=Conversation::with('room')->withCount('messages')->where(function($q)use($r){$q->where(fn($guest)=>$guest->whereNull('user_id')->whereIn('public_id',$r->session()->get('guest_conversations',[])));if($r->user()&&!$r->user()->is_admin)$q->orWhere('user_id',$r->user()->id);})->latest('updated_at')->get();
        return view('messages.create',compact('room','threads'));
    }
    public function store(Request $r) {
        if($r->user()&&!$r->user()->is_admin)$r->merge(['guest_name'=>$r->user()->name,'guest_email'=>$r->user()->email]);
        $data=$r->validate(['guest_name'=>['required','string','max:120'],'guest_email'=>['nullable','email','max:190'],
            'room_id'=>['nullable','integer','exists:rooms,id'],'body'=>['required','string','max:5000']]);
        $thread=\Illuminate\Support\Facades\DB::transaction(function()use($data,$r) {
            $thread=Conversation::create(collect($data)->except('body')->all()+['public_id'=>(string)Str::uuid(),'user_id'=>$r->user()&&!$r->user()->is_admin?$r->user()->id:null]);
            $thread->messages()->create(['body'=>$data['body'],'from_owner'=>false]);
            AdminNotification::create(['title'=>'New Message','body'=>$thread->guest_name.' started a conversation.','route_name'=>'admin.conversations.show','record_id'=>$thread->id]);
            return $thread;
        });
        $ids=$r->session()->get('guest_conversations',[]);$ids[]=$thread->public_id;$r->session()->put('guest_conversations',$ids);
        return redirect()->route('messages.show',$thread->public_id);
    }
    public function show(Request $r,string $publicId) { $conversation=$this->own($r,$publicId);$conversation->setRelation('messages',$conversation->messages()->reorder('id','desc')->limit(100)->get()->reverse()->values());$threads=Conversation::with('room')->withCount('messages')->where(function($q)use($r){$q->where(fn($guest)=>$guest->whereNull('user_id')->whereIn('public_id',$r->session()->get('guest_conversations',[])));if($r->user()&&!$r->user()->is_admin)$q->orWhere('user_id',$r->user()->id);})->latest('updated_at')->limit(30)->get();return view('messages.show',compact('conversation','threads')); }
    public function feed(Request $r,string $publicId) { $data=$r->validate(['after'=>['nullable','integer','min:0']]); return response()->json($this->own($r,$publicId)->messages()->where('id','>',$data['after']??0)->select('id','body','from_owner','created_at')->limit(100)->get())->header('Cache-Control','private, no-store'); }
    public function reply(Request $r,string $publicId) {
        $thread=$this->own($r,$publicId);$data=$r->validate(['body'=>['required','string','max:5000']]);
        $message=\Illuminate\Support\Facades\DB::transaction(function()use($thread,$data){
            $thread=Conversation::whereKey($thread->id)->lockForUpdate()->firstOrFail();
            $message=$thread->messages()->create($data+['from_owner'=>false]);
            $thread->touch();
            \App\Services\ConversationInbox::restoreOnNewMessage($thread->id);
            return $message;
        });
        if($r->expectsJson())return response()->json($message->only(['id','body','from_owner','created_at']),201)->header('Cache-Control','private, no-store');
        return redirect()->route('messages.show',$publicId)->with('status','Message sent to the owner.');
    }
}
