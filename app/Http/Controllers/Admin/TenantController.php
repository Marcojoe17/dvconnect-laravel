<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RentalApplication;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\User;
use App\Support\Money;
use App\Support\Occupancy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class TenantController extends Controller
{
    public function index()
    {
        return view('admin.tenants.index', ['users' => User::where('is_admin', false)->with(['tenancies' => fn ($q) => $q->with('room')->latest('move_in_date')])->orderBy('name')->paginate(20)]);
    }
    public function create() { return view('admin.tenants.form', ['tenant' => new User]); }
    public function store(Request $request)
    {
        $data = $this->profileData($request);
        $data['password'] = $request->validate(['password' => ['required', 'string', 'confirmed', Password::min(8)]])['password'];
        $user = User::create($data);
        return redirect()->route('admin.tenants.show', $user)->with('status', 'Tenant account created. Share the initial password securely, or send an account setup link.');
    }
    public function show(User $tenant)
    {
        abort_if($tenant->is_admin, 404);
        return view('admin.tenants.show', ['tenant' => $tenant, 'tenancies' => $tenant->tenancies()->with('room')->latest('move_in_date')->get()]);
    }
    public function edit(User $tenant)
    {
        abort_if($tenant->is_admin, 404);
        return view('admin.tenants.form', compact('tenant'));
    }
    private function profileData(Request $request, ?User $tenant = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($tenant?->id)],
            'contact_number' => ['required', 'string', 'max:30'],
            'emergency_contact' => ['nullable', 'string', 'max:190'],
        ]);
    }
    public function update(Request $request, User $tenant)
    {
        abort_if($tenant->is_admin, 404);
        $data = $this->profileData($request, $tenant);
        if ($data['email'] !== $tenant->email) { $tenant->email_verified_at = null; }
        $tenant->fill($data)->save();
        return redirect()->route('admin.tenants.show', $tenant)->with('status', 'Tenant profile updated.');
    }
    public function room(Room $room)
    {
        return view('admin.tenants.room', ['room' => $room, 'tenancies' => $room->tenancies()->with('user')->whereNull('closed_at')->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', today()))->get()]);
    }
    public function assignment(Request $request)
    {
        $application = $request->filled('application') ? RentalApplication::where('status', 'approved')->findOrFail($request->integer('application')) : null;
        return view('admin.tenants.assign', [
            'application' => $application,
            'users' => User::where('is_admin', false)->orderBy('name')->get(), 'rooms' => Room::orderBy('name')->get(),
            'selectedUser' => $application?->user_id ?? $request->integer('user'),
            'selectedRoom' => $application?->room_id ?? $request->integer('room'),
        ]);
    }
    public function assign(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'move_in_date' => ['required', 'date'],
            'monthly_rent' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'application_id' => ['nullable', 'integer', 'exists:rental_applications,id'],
        ]);
        $tenancy = DB::transaction(function () use ($data) {
            $application = ! empty($data['application_id']) ? RentalApplication::whereKey($data['application_id'])->lockForUpdate()->firstOrFail() : null;
            if ($application && ($application->status !== 'approved' || $application->user_id !== (int) $data['user_id'] || $application->room_id !== (int) $data['room_id'])) {
                throw ValidationException::withMessages(['application_id' => 'Choose the approved applicant and room from this application.']);
            }
            return Occupancy::assign((int) $data['user_id'], (int) $data['room_id'], $data['move_in_date'], Money::cents((string) $data['monthly_rent']), $application?->id);
        }, 3);
        return redirect()->route('admin.tenants.show', $tenancy->user_id)->with('status', 'Occupancy recorded.');
    }
    public function end(Tenancy $tenancy)
    {
        Occupancy::close($tenancy);
        return redirect()->route('admin.tenants.show', $tenancy->user_id)->with('status', 'Room assignment closed. Historical bills and payments were kept.');
    }
}
