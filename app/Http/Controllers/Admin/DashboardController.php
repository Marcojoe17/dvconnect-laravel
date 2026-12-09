<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use App\Models\Bill;
use App\Models\Payment;
use App\Models\SiteSetting;
use App\Support\AdminReports;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class DashboardController extends Controller
{
    public function index()
    {
        $bills = Bill::with('payments', 'tenancy.user', 'tenancy.room')->get();
        return view('admin.dashboard', AdminReports::occupancy() + [
            'collected' => Payment::with('bill.payments')->where('status', 'confirmed')->whereBetween('paid_on', [today()->startOfMonth(), today()->endOfMonth()])->get()->sum(fn ($p) => $p->collectionParts()['rent'] ?? 0) + (int)\App\Models\Reservation::where('status','completed')->whereNotNull('confirmed_at')->whereBetween('confirmed_at',[today()->startOfMonth(),today()->endOfMonth()])->sum('rent_advance_cents'),
            'outstanding' => $bills->sum(fn ($b) => $b->rental_balance_cents),
            'upcoming' => $bills->filter(fn ($b) => $b->balance_cents > 0 && $b->due_date->betweenIncluded(today(), today()->addDays(30)))->sortBy('due_date')->take(10),
        ]);
    }
    public function reports(Request $request, string $kind = 'summary')
    {
        $data = $request->validate(['year' => ['nullable', 'integer', 'min:2000', 'max:2100']]);
        $year = (int) ($data['year'] ?? today()->year);
        $kind = $request->route('kind', $kind);
        abort_unless(in_array($kind, ['summary', 'rental', 'expenses', 'occupancy', 'overdue']), 404);
        return view('admin.reports.'.$kind, AdminReports::annual($year) + AdminReports::occupancy());
    }
    public function notifications(Request $request)
    {
        return view('admin.notifications', ['notifications' => AdminNotification::with(['readers' => fn ($q) => $q->where('users.id', $request->user()->id)])->latest()->paginate(20)]);
    }
    public function readNotification(Request $request, AdminNotification $notification)
    {
        $notification->readers()->syncWithoutDetaching([$request->user()->id => ['read_at' => now()]]);
        return back()->with('status', 'Notification marked as read for your account.');
    }
    public function account(Request $request)
    {
        return view('admin.account', ['user' => $request->user(), 'setting' => SiteSetting::find(1)]);
    }
    public function updateAccount(Request $request)
    {
        $data = $request->validateWithBag('profile', ['name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($request->user()->id), Rule::when($request->user()->email === \App\Support\FixedAdmin::EMAIL, [Rule::in([\App\Support\FixedAdmin::EMAIL])])],
            'contact_number' => ['required', 'string', 'max:30'], 'boarding_house_name' => ['required', 'string', 'max:120'],
            'gcash_number' => ['nullable','regex:/^(09[0-9]{9}|\\+639[0-9]{9})$/'], 'gcash_name' => ['nullable','string','max:120'],
        ]);
        DB::transaction(function () use ($request, $data) {
            $user = $request->user();
            if ($user->email !== $data['email']) { $user->email_verified_at = null; }
            $user->fill(collect($data)->except(['boarding_house_name','gcash_number','gcash_name'])->all())->save();
            SiteSetting::updateOrCreate(['id' => 1], ['boarding_house_name' => $data['boarding_house_name'], 'gcash_number' => $data['gcash_number'] ?? null, 'gcash_name' => $data['gcash_name'] ?? null]);
        });
        return back()->with('status', 'Account settings updated.');
    }
    public function updatePassword(Request $request)
    {
        $data = $request->validateWithBag('password', ['current_password' => ['required', 'current_password'], 'password' => ['required', 'string', 'confirmed', Password::min(8)]]);
        $request->user()->forceFill(['password' => Hash::make($data['password']), 'remember_token' => null])->save();
        $request->session()->regenerate();
        return back()->with('status', 'Password updated.');
    }
}
