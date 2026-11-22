<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use Illuminate\Http\Request;

class InquiryController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'contact_number' => ['nullable', 'string', 'max:30'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($data) {
            $record = Inquiry::create($data);
            \App\Models\AdminNotification::create(['title' => 'New Room Inquiry', 'body' => $data['full_name'].' sent a room inquiry.',
                'route_name' => 'admin.inquiries.show', 'record_id' => $record->id]);
        });

        return redirect()->route('contact')->with('status', 'Message sent. The owner will reply by email or phone.');
    }
}
