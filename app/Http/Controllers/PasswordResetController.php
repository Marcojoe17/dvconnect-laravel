<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class PasswordResetController extends Controller
{
    public function forgot() { return view('auth.forgot-password'); }
    public function email(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        try { if (! User::where('email', $request->input('email'))->where('account_setup_pending', true)->exists()) Password::sendResetLink($request->only('email')); }
        catch (\Throwable $e) { report($e); }
        return back()->with('status', 'If that account exists and mail is configured, a reset link will be sent. Contact the owner if it does not arrive.');
    }
    public function form(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }
    public function reset(Request $request)
    {
        $data = $request->validate(['token' => ['required', 'string'], 'email' => ['required', 'email'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(8)]]);
        if (User::where('email', $data['email'])->where('account_setup_pending', true)->exists()) { return back()->withErrors(['email' => 'Use the account setup invitation sent by the owner.']); }
        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });
        if ($status !== Password::PASSWORD_RESET) { return back()->withErrors(['email' => __($status)])->withInput($request->only('email')); }
        return redirect()->route('login')->with('status', 'Password set. You can now log in.');
    }
    public function invite(User $tenant)
    {
        abort_if($tenant->is_admin, 404);
        if ($tenant->account_setup_pending) {
            $reservation = \App\Models\Reservation::where('tenant_id', $tenant->id)->orWhereHas('members', fn($q)=>$q->where('tenant_id',$tenant->id))->firstOrFail();
            return redirect()->route('admin.reservations.account', $reservation);
        }
        try { $status = Password::sendResetLink(['email' => $tenant->email]); }
        catch (\Throwable $e) { report($e); return back()->withErrors(['invitation' => 'The account link could not be sent. Check the mail configuration.']); }
        if ($status !== Password::RESET_LINK_SENT) { return back()->withErrors(['invitation' => __($status)]); }
        return back()->with('status', in_array(config('mail.default'), ['log', 'array'])
            ? 'Account setup link prepared by the development mail transport. No external email was sent.'
            : 'Account setup link handed to the configured email service.');
    }
}
