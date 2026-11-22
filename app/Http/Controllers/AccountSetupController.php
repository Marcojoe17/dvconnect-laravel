<?php
namespace App\Http\Controllers;
use App\Models\{TenantInvitation,User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
class AccountSetupController extends Controller {
    private function lookup(string $token) {
        abort_unless(strlen($token)===64,404);
        return TenantInvitation::where('token_hash',hash('sha256',$token))->whereNull('used_at')->where('expires_at','>',now())->firstOrFail();
    }
    public function form(string $token) { $invitation=$this->lookup($token);return view('auth.account-setup',compact('invitation','token')); }
    public function store(Request $r,string $token) {
        $data=$r->validate(['password'=>['required','string','confirmed',Password::min(8)]]);
        DB::transaction(function()use($token,$data){
            $initial=$this->lookup($token);
            $user=User::whereKey($initial->user_id)->lockForUpdate()->firstOrFail();
            $record=TenantInvitation::whereKey($initial->id)->lockForUpdate()->firstOrFail();
            abort_if($record->used_at || $record->expires_at->isPast() || !$user->account_setup_pending,410);
            $user->forceFill(['password'=>$data['password'],'account_setup_pending'=>false,'email_verified_at'=>now(),'remember_token'=>Str::random(60)])->save();
            $record->update(['used_at'=>now()]);
        },3);
        return redirect()->route('account.setup.success')->with('setup_success',true);
    }
    public function success(Request $r) { abort_unless($r->session()->get('setup_success'),404);return view('auth.account-setup-success'); }
}
