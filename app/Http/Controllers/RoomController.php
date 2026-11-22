<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public const PRICE_RANGES = [
        'below_3000' => ['Below ₱3,000', [null, 2999]],
        '3000_4000' => ['₱3,000 – ₱4,000', [3000, 4000]],
        'above_4000' => ['Above ₱4,000', [4001, null]],
    ];

    public function index(Request $request)
    {
        $types = array_intersect((array) $request->input('type', []), array_keys(Room::TYPES));
        $prices = array_intersect((array) $request->input('price', []), array_keys(self::PRICE_RANGES));
        $search = trim((string) $request->input('q', ''));

        $rooms = Room::query()
            ->when($types, fn ($q) => $q->whereIn('type', $types))
            ->when($prices, function ($q) use ($prices) {
                $q->where(function ($q) use ($prices) {
                    foreach ($prices as $key) {
                        [$min, $max] = self::PRICE_RANGES[$key][1];
                        $q->orWhere(function ($q) use ($min, $max) {
                            if ($min !== null) $q->where('price', '>=', $min);
                            if ($max !== null) $q->where('price', '<=', $max);
                        });
                    }
                });
            })
            ->when($request->boolean('available'), fn ($q) => $q->available())
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';
                $q->where(fn ($q) => $q->where('name', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('type', 'like', $like));
            })
            ->orderBy('id')
            ->get()->filter(fn ($room) => ! $request->boolean('available') || $room->is_available);

        return view('rooms.index', [
            'rooms' => $rooms,
            'types' => $types,
            'prices' => $prices,
            'search' => $search,
            'onlyAvailable' => $request->boolean('available'),
            'priceRanges' => self::PRICE_RANGES,
        ]);
    }

    public function show(Room $room)
    {
        return view('rooms.show', compact('room'));
    }
}
