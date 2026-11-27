<?php

namespace App\Http\Controllers;

use App\Models\RentalApplication;
use App\Models\Room;
use Illuminate\Http\Request;

class RentalApplicationController extends Controller
{
    public function create(Request $request)
    {
        return view('applications.create', [
            'rooms' => Room::available()->orderBy('id')->get(),
            'selected' => $request->integer('room'),
            'user' => $request->user(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'contact_number' => ['required', 'string', 'max:30'],
            'emergency_contact' => ['required', 'string', 'max:190'],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'move_in_date' => ['required', 'date', 'after_or_equal:today'],
            'valid_id' => ['required', 'image', 'max:4096'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        $path = null;
        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($request, $data, &$path) {
                // Coordinate with admin assignment/deletion so a room cannot disappear mid-application.
                $room = Room::whereKey($data['room_id'])->lockForUpdate()->firstOrFail();
                if (! $room->is_available) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['room_id' => 'That unit is no longer available. Choose another unit.']);
                }
                $path = $request->file('valid_id')->store('valid-ids', 'local');
                $record = RentalApplication::create([
                    'user_id' => $request->user()->id, 'room_id' => $room->id,
                    'full_name' => $data['full_name'], 'email' => $data['email'],
                    'contact_number' => $data['contact_number'], 'emergency_contact' => $data['emergency_contact'],
                    'move_in_date' => $data['move_in_date'], 'valid_id_path' => $path, 'message' => $data['message'] ?? null,
                ]);
                \App\Models\AdminNotification::create(['title' => 'New Rental Application',
                    'body' => $data['full_name'].' submitted a rental application.',
                    'route_name' => 'admin.applications.show', 'record_id' => $record->id]);
            });
        } catch (\Throwable $e) {
            if ($path) { \Illuminate\Support\Facades\Storage::disk('local')->delete($path); }
            throw $e;
        }

        return redirect()->route('applications.submitted')->with('applicant', strtok($data['full_name'], ' '));
    }

    public function submitted()
    {
        if (! session()->has('applicant')) {
            return redirect()->route('home');
        }

        return view('applications.submitted', ['name' => session('applicant')]);
    }
}
