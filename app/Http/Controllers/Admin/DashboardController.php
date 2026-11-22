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
            'collected' => Payment::where('status', 'confirmed')->whereHas('bill', fn ($q) => $q->where('type', 'rent'))
                ->whereBetween('paid_on', [today()->startOfMonth(), today()->endOfMonth()])->sum('amount_cents'),
            'outstanding' => $bills->where('type', 'rent')->sum(fn ($b) => $b->balance_cents),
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
            'downpayment_amount' => ['nullable','numeric','decimal:0,2','min:1','max:99999999.99'],
        ]);
        DB::transaction(function () use ($request, $data) {
            $user = $request->user();
            if ($user->email !== $data['email']) { $user->email_verified_at = null; }
            $user->fill(collect($data)->except(['boarding_house_name','gcash_number','gcash_name','downpayment_amount'])->all())->save();
            SiteSetting::updateOrCreate(['id' => 1], ['boarding_house_name' => $data['boarding_house_name'], 'gcash_number' => $data['gcash_number'] ?? null, 'gcash_name' => $data['gcash_name'] ?? null, 'downpayment_cents' => !empty($data['downpayment_amount']) ? \App\Support\Money::cents((string)$data['downpayment_amount']) : null]);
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
