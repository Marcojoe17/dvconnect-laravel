<?php
namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Bill;
use App\Models\Payment;
use App\Models\TenantNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class TenantController extends Controller
{
    public function dashboard(Request $request)
    {
        return view('tenant.dashboard', [
            'tenancy' => $request->user()->assignedTenancy(),
            'payments' => Payment::with('bill')->whereHas('bill.tenancy', fn ($q) => $q->where('user_id', $request->user()->id))
                ->where('status', 'confirmed')->latest('paid_on')->limit(5)->get(),
        ]);
    }

    public function room(Request $request)
    {
        return view('tenant.room', ['tenancy' => $request->user()->assignedTenancy()]);
    }

    public function announcements(Request $request)
    {
        $tenancy = $request->user()->currentTenancy();
        return view('tenant.announcements', [
            'announcements' => Announcement::where('published_at', '<=', now())
                ->where(function ($q) use ($tenancy) {
                    $q->whereNull('room_id');
                    if ($tenancy) { $q->orWhere('room_id', $tenancy->room_id); }
                })->latest('published_at')->paginate(10),
            'bills' => $tenancy ? $tenancy->bills()->with('payments')->orderByDesc('period')->limit(12)->get() : collect(),
        ]);
    }

    public function notifications(Request $request)
    {
        return view('tenant.notifications', [
            'notifications' => TenantNotification::where('user_id', $request->user()->id)->latest()->paginate(15),
        ]);
    }

    public function readNotification(Request $request, int $notification)
    {
        $record = TenantNotification::where('user_id', $request->user()->id)->findOrFail($notification);
        if (! $record->read_at) { $record->update(['read_at' => now()]); }
        return back()->with('status', 'Notification marked as read.');
    }

    public function profile(Request $request)
    {
        return view('tenant.profile', ['user' => $request->user()]);
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validateWithBag('profile', [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($request->user()->id)],
            'contact_number' => ['required', 'string', 'max:30'],
            'emergency_contact' => ['nullable', 'string', 'max:190'],
        ]);
        $user = $request->user();
        if ($user->email !== $data['email']) { $user->email_verified_at = null; }
        $user->fill($data)->save();
        return redirect()->route('tenant.profile')->with('status', 'Profile updated.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ]);
        // Invalidate remember-me tokens and regenerate this session after changing credentials.
        $request->user()->forceFill(['password' => Hash::make($data['password']), 'remember_token' => null])->save();
        $request->session()->regenerate();
        return redirect()->route('tenant.profile')->with('status', 'Password updated.');
    }
}
