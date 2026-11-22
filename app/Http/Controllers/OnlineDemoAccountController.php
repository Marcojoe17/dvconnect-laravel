<?php
namespace App\Http\Controllers;
use App\Models\{Reservation,TenantInvitation,User};
use App\Support\ReservationAccounts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class OnlineDemoAccountController extends Controller {
 public function store(Request $request,Reservation $reservation){
  abort_unless(config('online-demo.enabled')&&$request->user()?->is_admin,404);
  ReservationAccounts::provision($reservation);
  $links=[];
  foreach(ReservationAccounts::members($reservation->fresh()) as $member){
   $entry=DB::transaction(function()use($member){
    $user=User::whereKey($member->tenant_id)->lockForUpdate()->firstOrFail();if(!$user->account_setup_pending)return null;
    $token=Str::random(64);
    TenantInvitation::updateOrCreate(['reservation_member_id'=>$member->id],['reservation_id'=>$member->reservation_id,'user_id'=>$user->id,'token_hash'=>hash('sha256',$token),'expires_at'=>now()->addHours(48),'used_at'=>null,'sent_at'=>null]);
    return ['name'=>$user->name,'email'=>$user->email,'url'=>route('account.setup',$token)];
   });if($entry)$links[]=$entry;
  }
  $request->session()->put('demo_setup_links.'.$reservation->id,$links);
  return redirect()->route('admin.reservations.account',$reservation)->with('status','Demo accounts are ready. No email was sent; use the private test setup links below.');
 }
}
