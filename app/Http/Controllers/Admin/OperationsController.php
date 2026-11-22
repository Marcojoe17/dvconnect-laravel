<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Expense;
use App\Models\MaintenanceRequest;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\TenantNotification;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class OperationsController extends Controller
{
    public function maintenance()
    {
        return view('admin.maintenance.index', ['requests' => MaintenanceRequest::with('tenancy.room', 'tenancy.user')->latest()->paginate(20)]);
    }
    public function maintenanceShow(MaintenanceRequest $maintenance)
    {
        return view('admin.maintenance.show', ['record' => $maintenance->load('tenancy.room', 'tenancy.user')]);
    }
    public function maintenancePhoto(MaintenanceRequest $maintenance)
    {
        abort_unless($maintenance->photo_path && Storage::disk('local')->exists($maintenance->photo_path), 404);
        return Storage::disk('local')->download($maintenance->photo_path);
    }
    public function maintenanceUpdate(Request $request, MaintenanceRequest $maintenance)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['pending', 'scheduled', 'in_progress', 'resolved'])]]);
        DB::transaction(function () use ($maintenance, $data) {
            $record = MaintenanceRequest::whereKey($maintenance->id)->lockForUpdate()->firstOrFail();
            if ($record->status !== $data['status']) {
                $record->update(['status' => $data['status'], 'resolved_on' => $data['status'] === 'resolved' ? today() : null]);
                TenantNotification::create(['user_id' => $record->tenancy->user_id, 'title' => 'Maintenance Status Updated', 'body' => $record->subject.': '.str_replace('_', ' ', $data['status']).'. Contact the owner for scheduling details.']);
            }
        });
        return back()->with('status', 'Maintenance status updated.');
    }
    public function announcements()
    {
        return view('admin.announcements.index', ['announcements' => Announcement::latest('published_at')->paginate(20), 'roomNames' => Room::pluck('name', 'id')]);
    }
    public function announcementCreate()
    {
        return view('admin.announcements.form', ['announcement' => new Announcement, 'rooms' => Room::orderBy('name')->get()]);
    }
    public function announcementShow(Announcement $announcement)
    {
        return view('admin.announcements.show', ['announcement' => $announcement, 'room' => $announcement->room_id ? Room::find($announcement->room_id) : null]);
    }
    public function announcementStore(Request $request)
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:190'], 'body' => ['required', 'string', 'max:5000'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'], 'bill_types' => ['nullable', 'array'],
            'bill_types.*' => [Rule::in(['rent', 'water', 'electricity'])],
        ]);
        $record = DB::transaction(function () use ($data) {
            $record = Announcement::create($data + ['published_at' => now()]);
            $userIds = Tenancy::active()->when($record->room_id, fn ($q, $id) => $q->where('room_id', $id))->distinct()->pluck('user_id');
            foreach ($userIds as $id) {
                TenantNotification::create(['user_id' => $id, 'title' => 'New Announcement', 'body' => $record->title.': view Announcements for details.']);
            }
            return $record;
        });
        return redirect()->route('admin.announcements.show', $record)->with('status', 'Announcement published and tenant in-app notifications created.');
    }
    public function expenses(Request $request)
    {
        $data = $request->validate(['type' => ['nullable', Rule::in(array_keys(Expense::TYPES))]]);
        return view('admin.expenses.index', ['expenses' => Expense::when($data['type'] ?? null, fn ($q, $type) => $q->where('type', $type))->latest('incurred_on')->paginate(20)->withQueryString(), 'selectedType' => $data['type'] ?? null]);
    }
    public function expenseCreate(Request $request)
    {
        return view('admin.expenses.form', ['selectedType' => $request->query('type', 'other')]);
    }
    public function expenseStore(Request $request)
    {
        $data = $request->validate(['type' => ['required', Rule::in(array_keys(Expense::TYPES))], 'billing_month' => ['required', 'date_format:Y-m'],
            'incurred_on' => ['required', 'date', 'before_or_equal:today'], 'description' => ['required', 'string', 'max:190'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'], 'note' => ['nullable', 'string', 'max:2000'],
        ]);
        Expense::create(['type' => $data['type'], 'billing_month' => $data['billing_month'].'-01', 'incurred_on' => $data['incurred_on'],
            'description' => $data['description'], 'amount_cents' => Money::cents((string) $data['amount']), 'note' => $data['note'] ?? null]);
        return redirect()->route('admin.expenses.index')->with('status', 'Expense recorded.');
    }
}
