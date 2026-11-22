<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RentalApplication;
use App\Models\TenantNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ApplicationController extends Controller
{
    public function index()
    {
        return view('admin.applications.index', ['applications' => RentalApplication::with('room')->latest()->paginate(20)]);
    }
    public function show(RentalApplication $application)
    {
        return view('admin.applications.show', ['application' => $application->load('room', 'user'), 'occupancy' => \App\Models\Tenancy::where('rental_application_id', $application->id)->first()]);
    }
    public function identity(RentalApplication $application)
    {
        abort_unless(Storage::disk('local')->exists($application->valid_id_path), 404);
        return Storage::disk('local')->download($application->valid_id_path);
    }
    public function verify(Request $request, RentalApplication $application)
    {
        $application->update(['identity_verified_at' => now(), 'reviewed_by' => $request->user()->id]);
        return back()->with('status', 'Identity marked as verified. Review the application before making a decision.');
    }
    public function review(Request $request, RentalApplication $application)
    {
        $data = $request->validate(['decision' => ['required', Rule::in(['approved', 'declined'])]]);
        DB::transaction(function () use ($application, $data, $request) {
            $record = RentalApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            if ($record->status !== 'pending') { throw ValidationException::withMessages(['application' => 'This application has already been reviewed.']); }
            if ($data['decision'] === 'approved' && ! $record->identity_verified_at) {
                throw ValidationException::withMessages(['application' => 'Verify the applicant identity before approving.']);
            }
            $record->update(['status' => $data['decision'], 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
            TenantNotification::create(['user_id' => $record->user_id, 'title' => 'Rental Application '.ucfirst($data['decision']),
                'body' => $record->room->name.': your application was '.$data['decision'].'. Contact the owner for the next steps.']);
        }, 3);
        return redirect()->route('admin.applications.show', $application)->with('status', 'Application decision recorded. Approval does not assign a room until occupancy is recorded.');
    }
}
