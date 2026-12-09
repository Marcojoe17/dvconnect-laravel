<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Reservation,Room,User,TenantInvitation};
use App\Support\{Occupancy,UnitCapacity,ReservationAccounts};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage,Mail,Hash};
use Illuminate\Support\Str;
use Illuminate\Validation\{Rule,ValidationException};
class ReservationController extends Controller {
    public function index(Request $r) {
        $data=$r->validate(['status'=>['nullable',Rule::in(['pending','completed','cancelled'])]]);
        return view('admin.reservations.index',['reservations'=>Reservation::with('room')->whereNotNull('submitted_at')
            ->when($data['status']??null,fn($q,$s)=>$q->where('status',$s))->latest()->paginate(20)->withQueryString()]);
    }
    public function show(Reservation $reservation) { return view('admin.reservations.show',['reservation'=>$reservation->load('room','tenant','invitation','members.tenant','members.invitation','members.tenancy.room')]); }
    public function proof(Reservation $reservation) {
        abort_unless($reservation->proof_path && Storage::disk('local')->exists($reservation->proof_path),404);
        return response()->file(Storage::disk('local')->path($reservation->proof_path),['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
    }
    public function review(Request $r,Reservation $reservation) {
        $data=$r->validate(['decision'=>['required',Rule::in(['completed','cancelled'])],'coverage_note'=>['nullable','string','max:2000']]);
        DB::transaction(function()use($r,$reservation,$data){
            $room=Room::whereKey($reservation->room_id)->lockForUpdate()->firstOrFail();
            $record=Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            if($record->status!=='pending' || !$record->submitted_at) throw ValidationException::withMessages(['reservation'=>'Only submitted pending reservations can be reviewed.']);
            if($data['decision']==='completed' && (!$room->is_available || UnitCapacity::remaining($room)<($record->occupant_count??1))) throw ValidationException::withMessages(['reservation'=>'The unit is no longer available. Resolve existing assignments before confirming.']);
            $record->update(['status'=>$data['decision'],'coverage_note'=>$data['coverage_note']??null,'reviewed_by'=>$r->user()->id,'confirmed_at'=>$data['decision']==='completed'?now():null]);
            // Confirm payment and provision the saved unit atomically; email is a separate action.
            if($data['decision']==='completed') ReservationAccounts::provision($record->fresh());
        },3);
        return $data['decision']==='completed' ? redirect()->route('admin.reservations.account',$reservation)->with('status','Downpayment confirmed. Tenant accounts were created and assigned to the reserved unit automatically. You can now email the account setup links.')
            : redirect()->route('admin.reservations.show',$reservation)->with('status','Reservation cancelled. Arrange any refund directly with the applicant.');
    }
    public function account(Reservation $reservation) {
        abort_unless($reservation->status==='completed',404);
        return view('admin.reservations.account',['reservation'=>$reservation->load('room','tenant','invitation','members.tenant','members.invitation','members.tenancy.room')]);
    }
    public function provision(Request $r,Reservation $reservation) {
        if(in_array(config('mail.mailers.'.config('mail.default').'.transport'),['log','array']) || in_array(config('mail.default'),['log','array']))
            throw ValidationException::withMessages(['email'=>'Configure SMTP in .env before sending an account setup email. No email has been sent.']);
        $selected=$r->validate(['resend_member'=>['nullable','integer','min:1']])['resend_member']??null;
        if($selected && !$reservation->members()->whereKey($selected)->exists()) abort(404);
        ReservationAccounts::provision($reservation);
        $members=ReservationAccounts::members($reservation->fresh());
        $failed=[];
        foreach($members as $member) {
            if($selected && $member->id!==(int)$selected) continue;
            if(!$member->tenant->account_setup_pending) continue;
            try { ReservationAccounts::send($member,$selected!==null || $members->count()===1); }
            catch(ValidationException $e) { throw $e; }
            catch(\Throwable $e) { report($e);$failed[]='Person '.$member->position; }
        }
        if($failed) return redirect()->route('admin.reservations.account',$reservation)->withErrors(['email'=>
            'The tenant account'.($members->count()>1?'s were':' was').' created, but the setup email could not be sent for '.implode(', ',$failed).'. Check SMTP settings and use Send as an Email again. Successfully sent links remain valid.']);
        return redirect()->route('admin.reservations.created',$reservation);
    }
    public function created(Reservation $reservation) {
        abort_unless($reservation->tenant_id && $reservation->members()->count()===($reservation->occupant_count??1),404);
        $members=$reservation->members()->with('tenant','invitation')->get();
        abort_unless($members->every(fn($m)=>$m->tenant && (!$m->tenant->account_setup_pending || $m->invitation?->sent_at)),404);
        $reservation->setRelation('members',$members);
        return view('admin.reservations.created',compact('reservation'));
    }
}
