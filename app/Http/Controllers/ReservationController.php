<?php
namespace App\Http\Controllers;
use App\Models\{Reservation,Room,SiteSetting,User,AdminNotification};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\{Rule,ValidationException};
class ReservationController extends Controller {
    private function own(Request $request, string $publicId): Reservation {
        abort_unless(in_array($publicId,$request->session()->get('guest_reservations',[]),true),404);
        return Reservation::with('room')->where('public_id',$publicId)->firstOrFail();
    }
    public function create(Room $room) {
        abort_unless($room->is_available,404);
        return view('reservations.create',compact('room'));
    }
    public function store(Request $request, Room $room) {
        // Older single-person forms remain accepted; group requests must explicitly provide every person.
        if (!$request->exists('occupants') && !$request->exists('rental_type') && !$request->exists('occupant_count')) {
            $request->merge(['rental_type'=>'individual','occupant_count'=>1,'occupants'=>[$request->only('full_name','email','contact_number','emergency_contact')]]);
        }
        $people=$request->input('occupants');
        if(is_array($people)) {
            foreach($people as &$person) if(is_array($person) && is_string($person['email']??null)) $person['email']=strtolower(trim($person['email']));
            unset($person);$request->merge(['occupants'=>$people]);
        }
        $data=$request->validate([
            'rental_type'=>['required',Rule::in(['individual','group'])],
            'occupant_count'=>['required','integer','min:1','max:20'],
            'occupants'=>['required','array','min:1','max:20'],
            'occupants.*'=>['required','array:full_name,email,contact_number,emergency_contact'],
            'occupants.*.full_name'=>['required','string','max:120'],
            'occupants.*.email'=>['required','email','max:190','distinct:ignore_case'],
            'occupants.*.contact_number'=>['required','string','max:30'],
            'occupants.*.emergency_contact'=>['required','string','max:190'],
            'move_in_date'=>['required','date','after_or_equal:today'],'message'=>['nullable','string','max:4000'],'terms'=>['accepted']]);
        $count=(int)$data['occupant_count'];$people=array_values($data['occupants']);
        if(count($people)!==$count || ($data['rental_type']==='individual' && $count!==1) || ($data['rental_type']==='group' && $count<2))
            throw ValidationException::withMessages(['occupant_count'=>'The selected rental type, occupant count and number of completed person cards must match.']);
        foreach($people as $index=>$person) {
            if($person['email']===\App\Support\FixedAdmin::EMAIL || User::whereRaw('LOWER(email) = ?',[$person['email']])->exists())
                throw ValidationException::withMessages(["occupants.$index.email"=>'This email already has an account or is reserved. Contact the owner. Each person needs their own email.']);
        }
        if($room->is_commercial && $count!==1)throw ValidationException::withMessages(['occupant_count'=>'A commercial space uses one lease contact.']);
        $record=DB::transaction(function() use($data,$room,$people,$count) {
            $unit=Room::whereKey($room->id)->lockForUpdate()->firstOrFail();
            if($unit->is_commercial && $count!==1)throw ValidationException::withMessages(['occupant_count'=>'A commercial space uses one lease contact.']);
            if (!$unit->is_available || \App\Support\UnitCapacity::remaining($unit)<$count) throw ValidationException::withMessages(['occupant_count'=>'The unit does not have enough available places for this group.']);
            if((int)$unit->price<=0)throw ValidationException::withMessages(['reservation'=>'The owner must enter a positive monthly rent for this unit before it can be reserved.']);
            $record=Reservation::create($people[0]+['room_id'=>$unit->id,'public_id'=>(string)Str::uuid(),'occupant_count'=>$count,
                'move_in_date'=>$data['move_in_date'],'message'=>$data['message']??null,'downpayment_cents'=>\App\Support\HousePolicy::downpayment($unit),'security_deposit_cents'=>\App\Support\HousePolicy::monthlyRent($unit),'rent_advance_cents'=>\App\Support\HousePolicy::monthlyRent($unit)]);
            foreach($people as $i=>$person) $record->members()->create($person+['position'=>$i+1]);
            return $record;
        },3);
        $ids=$request->session()->get('guest_reservations',[]); $ids[]=$record->public_id; $request->session()->put('guest_reservations',$ids);
        return redirect()->route('reservations.payment',$record->public_id);
    }
    public function payment(Request $request,string $publicId) {
        $reservation=$this->own($request,$publicId);
        if($reservation->submitted_at || $reservation->status!=='pending') return redirect()->route('reservations.status',$publicId);
        return view('reservations.payment',['reservation'=>$reservation,'setting'=>SiteSetting::find(1)]);
    }
    public function submit(Request $request,string $publicId) {
        $own=$this->own($request,$publicId);
        $data=$request->validate(['payment_method'=>['required',Rule::in(['Cash','GCash'])],
            'reference_number'=>['required_if:payment_method,GCash','nullable','string','max:100'],
            'proof'=>['required_if:payment_method,GCash','nullable','image','mimes:jpg,jpeg,png','max:5120']]);
        $path=null;
        try { DB::transaction(function() use($own,$data,$request,&$path) {
            $record=Reservation::whereKey($own->id)->lockForUpdate()->firstOrFail();
            if($record->submitted_at || $record->status!=='pending') throw ValidationException::withMessages(['payment'=>'This reservation already has a submission or is closed.']);
            $number=SiteSetting::find(1)?->gcash_number;
            if($data['payment_method']==='GCash' && !$number) throw ValidationException::withMessages(['payment_method'=>'GCash is unavailable until the owner configures the receiving number.']);
            if($request->hasFile('proof')) $path=$request->file('proof')->store('reservation-proofs','local');
            $record->update(['payment_method'=>$data['payment_method'],'reference_number'=>$data['reference_number']??null,'proof_path'=>$path,'gcash_number'=>$data['payment_method']==='GCash'?$number:null,'submitted_at'=>now()]);
            AdminNotification::create(['title'=>'Reservation Submitted','body'=>$record->full_name.' reserved '.$record->room->name,'route_name'=>'admin.reservations.show','record_id'=>$record->id]);
        }); } catch(\Throwable $e) { if($path) Storage::disk('local')->delete($path); throw $e; }
        return redirect()->route('reservations.status',$publicId);
    }
    public function status(Request $request,string $publicId) { return view('reservations.status',['reservation'=>$this->own($request,$publicId)]); }
    public function cancel(Request $request,string $publicId) {
        $own=$this->own($request,$publicId);
        DB::transaction(function()use($own){ $record=Reservation::whereKey($own->id)->lockForUpdate()->firstOrFail();
            if($record->status!=='pending') throw ValidationException::withMessages(['reservation'=>'Only a pending reservation can be cancelled. Contact the owner for completed payments.']);
            $record->update(['status'=>'cancelled']);
        }); return back()->with('status','Reservation cancelled. Contact the owner about any payment already sent.');
    }
}
