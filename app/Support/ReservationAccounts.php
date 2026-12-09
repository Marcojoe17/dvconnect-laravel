<?php
namespace App\Support;
use App\Models\{Reservation,ReservationMember,Room,User,TenantInvitation};
use Illuminate\Support\Facades\{DB,Mail};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
class ReservationAccounts {
 public static function members(Reservation $record) {
  // Compatibility for pre-update single reservations and trusted console-created records.
  if(!$record->members()->exists() && ($record->occupant_count??1)==1) {
   $member=$record->members()->create(['position'=>1,'full_name'=>$record->full_name,'email'=>strtolower($record->email),
    'contact_number'=>$record->contact_number,'emergency_contact'=>$record->emergency_contact,'tenant_id'=>$record->tenant_id,'tenancy_id'=>$record->tenancy_id]);
   TenantInvitation::where('reservation_id',$record->id)->whereNull('reservation_member_id')->update(['reservation_member_id'=>$member->id]);
  }
  return $record->members()->with('tenant','invitation')->get();
 }
 public static function provision(Reservation $reservation): void {
  DB::transaction(function()use($reservation){
   $room=Room::whereKey($reservation->room_id)->lockForUpdate()->firstOrFail();
   $record=Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();
   if($record->status!=='completed' || !$record->confirmed_at) throw ValidationException::withMessages(['reservation'=>'Confirm the downpayment first.']);
   $members=self::members($record);$count=(int)($record->occupant_count??1);
   if($members->count()!==$count) throw ValidationException::withMessages(['reservation'=>'The number of saved group members does not match the reservation.']);
   if($members->every(fn($m)=>$m->tenant_id && $m->tenancy_id)) { \App\Services\ReservationFunding::grant($record); return; }
   if($members->contains(fn($m)=>$m->tenant_id || $m->tenancy_id)) throw ValidationException::withMessages(['reservation'=>'This group has an incomplete assignment. Contact the owner before retrying.']);
   if(UnitCapacity::remaining($room,$record->id)<$count) throw ValidationException::withMessages(['reservation'=>'No unit capacity remains for the entire group.']);
   $emails=$members->pluck('email')->map(fn($s)=>strtolower($s));
   if($emails->unique()->count()!==$count) throw ValidationException::withMessages(['email'=>'Every group member needs a different email address.']);
   // Validate the whole group before creating anyone; never overwrite an existing account.
   foreach($emails as $email) if($email===FixedAdmin::EMAIL || User::whereRaw('LOWER(email) = ?',[$email])->exists())
    throw ValidationException::withMessages(['email'=>'A group member email already belongs to an account. No accounts were overwritten. Contact the applicant.']);
   $total=$record->rent_advance_cents ?? $room->price*100;$share=intdiv($total,$count);$remainder=$total%$count;
   foreach($members as $i=>$member){
    $tenant=new User(['name'=>$member->full_name,'email'=>strtolower($member->email),'contact_number'=>$member->contact_number,
     'emergency_contact'=>$member->emergency_contact,'password'=>Str::random(64)]);
    $tenant->account_setup_pending=true;$tenant->is_admin=false;$tenant->save();
    $tenancy=Occupancy::assign($tenant->id,$room->id,max(today()->toDateString(),$record->move_in_date->toDateString()),$share+($i<$remainder?1:0),null,$record->id);
    $member->update(['tenant_id'=>$tenant->id,'tenancy_id'=>$tenancy->id]);
    if($i===0) $record->update(['tenant_id'=>$tenant->id,'tenancy_id'=>$tenancy->id]);
   }
   \App\Services\ReservationFunding::grant($record->fresh());
  },3);
 }
 public static function send(ReservationMember $member,bool $resend=false): string {
  return DB::transaction(function()use($member,$resend){
   $user=User::whereKey($member->tenant_id)->lockForUpdate()->firstOrFail();
   if(!$user->account_setup_pending) return 'active';
   $previous=TenantInvitation::where('reservation_member_id',$member->id)->lockForUpdate()->first();
   if($previous?->sent_at && $previous->expires_at->isFuture() && !$previous->used_at) {
    if(!$resend) return 'sent';
    if($previous->sent_at->gt(now()->subMinute())) throw ValidationException::withMessages(['email'=>'A setup email was just sent. Please wait a minute before resending.']);
   }
   $token=Str::random(64);
   $invitation=TenantInvitation::updateOrCreate(['reservation_member_id'=>$member->id],['reservation_id'=>$member->reservation_id,'user_id'=>$user->id,
    'token_hash'=>hash('sha256',$token),'expires_at'=>now()->addHours(48),'sent_at'=>null,'used_at'=>null]);
   Mail::to($user->email)->send(new \App\Mail\TenantSetupMail($user->name,$member->reservation->room->name,route('account.setup',$token)));
   $invitation->update(['sent_at'=>now()]);return 'sent';
  });
 }
}
