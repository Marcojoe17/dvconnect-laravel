<?php
namespace App\Http\Controllers;

use App\Models\MaintenanceRequest;
use App\Models\TenantNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class TenantMaintenanceController extends Controller
{
    private function ownRequest(Request $request, int $id): MaintenanceRequest
    {
        return MaintenanceRequest::with('tenancy.room')->whereHas('tenancy', fn ($q) => $q->where('user_id', $request->user()->id))->findOrFail($id);
    }

    public function index(Request $request)
    {
        return view('tenant.maintenance.index', [
            'requests' => MaintenanceRequest::with('tenancy.room')->whereHas('tenancy', fn ($q) => $q->where('user_id', $request->user()->id))->latest()->paginate(15),
            'tenancy' => $request->user()->currentTenancy(),
        ]);
    }

    public function create(Request $request)
    {
        return view('tenant.maintenance.create', ['tenancy' => $request->user()->currentTenancy()]);
    }

    public function store(Request $request)
    {
        $tenancy = $request->user()->currentTenancy();
        abort_unless($tenancy, 403, 'An active unit assignment is required to request maintenance.');
        $data = $request->validate([
            'issue_type' => ['required', Rule::in(MaintenanceRequest::ISSUE_TYPES)],
            'subject' => ['required', 'string', 'max:190'],
            'description' => ['required', 'string', 'max:4000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:4096'],
        ]);
        $path = $request->hasFile('photo') ? $request->file('photo')->store('maintenance-photos', 'local') : null;
        try {
            $record = DB::transaction(function () use ($tenancy, $request, $data, $path) {
                $record = $tenancy->maintenanceRequests()->create([
                    'issue_type' => $data['issue_type'], 'subject' => $data['subject'],
                    'description' => $data['description'], 'photo_path' => $path, 'status' => 'pending',
                ]);
                TenantNotification::create(['user_id' => $request->user()->id,
                    'title' => 'Maintenance Request Submitted', 'body' => $data['subject'].': your request has been recorded.']);
                \App\Models\AdminNotification::create(['title' => 'Maintenance Request', 'body' => $request->user()->name.': '.$data['subject'], 'route_name' => 'admin.maintenance.show', 'record_id' => $record->id]);
                return $record;
            });
        } catch (\Throwable $e) {
            if ($path) { Storage::disk('local')->delete($path); }
            throw $e;
        }
        return redirect()->route('tenant.maintenance.submitted', $record);
    }

    public function show(Request $request, int $maintenance)
    {
        return view('tenant.maintenance.show', ['record' => $this->ownRequest($request, $maintenance)]);
    }

    public function submitted(Request $request, int $maintenance)
    {
        return view('tenant.maintenance.submitted', ['record' => $this->ownRequest($request, $maintenance)]);
    }

    public function photo(Request $request, int $maintenance)
    {
        $record = $this->ownRequest($request, $maintenance);
        abort_unless($record->photo_path && Storage::disk('local')->exists($record->photo_path), 404);
        return Storage::disk('local')->download($record->photo_path);
    }
}
