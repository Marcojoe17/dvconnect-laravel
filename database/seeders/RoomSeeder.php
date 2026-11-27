<?php

namespace Database\Seeders;

use App\Models\Room;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $amenities = ['Bed', 'Closet', 'Electric Fan', 'Wi-Fi', 'Tables'];
        $description = 'A cozy and well-ventilated unit, ideal for students and working professionals.';

        $rooms = [
            ['name' => 'Unit 1', 'type' => 'single', 'price' => 3500, 'capacity' => 1, 'size_sqm' => 12, 'status' => 'available'],
            ['name' => 'Unit 2', 'type' => 'shared', 'price' => 3000, 'capacity' => 2, 'size_sqm' => 16, 'status' => 'available'],
            ['name' => 'Unit 3', 'type' => 'family', 'price' => 4000, 'capacity' => 4, 'size_sqm' => 24, 'status' => 'available'],
            ['name' => 'Unit 4', 'type' => 'single', 'price' => 3500, 'capacity' => 1, 'size_sqm' => 12, 'status' => 'available'],
        ];

        foreach ($rooms as $index=>$room) {
            $room['unit_number']=$index+1;
            Room::firstOrCreate(
                ['unit_number' => $room['unit_number']],
                $room + ['amenities' => $amenities, 'description' => $description]
            );
        }
    }
}
