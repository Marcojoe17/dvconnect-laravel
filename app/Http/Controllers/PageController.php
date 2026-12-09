<?php

namespace App\Http\Controllers;

use App\Models\Room;

class PageController extends Controller
{
    public function home()
    {
        return view('pages.home', ['rooms' => Room::orderBy('id')->take(4)->get()]);
    }

    public function about()
    {
        return view('pages.about');
    }

    public function contact()
    {
        $owner = \App\Models\User::where('is_admin', true)->orderBy('id')->first();
        return view('pages.contact', [
            'owner' => [
                'name' => $owner?->name ?: 'DVConnect Owner',
                'phone' => $owner?->contact_number ?: 'Use Message Owner',
                'email' => $owner?->email ?: 'Use Message Owner',
                'location' => \App\Support\DacsvilleLocation::ADDRESS,
            ],
            'room' => request('room'),
        ]);
    }
}
