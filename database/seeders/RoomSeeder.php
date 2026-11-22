<?php

namespace Database\Seeders;

use App\Models\Room;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $amenities = ['Bed', 'Closet', 'Electric Fan', 'Wi-Fi', 'Study Table'];
        $description = 'A cozy and well-ventilated room, ideal for students and working professionals.';

        $rooms = [
            ['name' => 'Room 1', 'type' => 'single', 'price' => 3500, 'capacity' => 1, 'size_sqm' => 12, 'status' => 'available'],
            ['name' => 'Room 2', 'type' => 'shared', 'price' => 3000, 'capacity' => 2, 'size_sqm' => 16, 'status' => 'available'],
            ['name' => 'Room 3', 'type' => 'family', 'price' => 4000, 'capacity' => 4, 'size_sqm' => 24, 'status' => 'occupied'],
            ['name' => 'Room 4', 'type' => 'single', 'price' => 3500, 'capacity' => 1, 'size_sqm' => 12, 'status' => 'available'],
        ];

        foreach ($rooms as $room) {
            Room::updateOrCreate(
                ['name' => $room['name']],
                $room + ['amenities' => $amenities, 'description' => $description]
            );
        }
    }
}
