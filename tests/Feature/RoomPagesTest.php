<?php
namespace Tests\Feature;

use App\Models\Room;
use App\Models\Tenancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomPagesTest extends TestCase
{
    use RefreshDatabase;

    private function room(array $overrides = []): Room
    {
        return Room::create(array_replace(['name' => 'Room 1', 'type' => 'single', 'price' => 3500,
            'capacity' => 1, 'size_sqm' => 12, 'status' => 'available', 'amenities' => ['Bed', 'Wi-Fi'],
            'description' => 'A bright room with a study area.', 'photo' => null], $overrides));
    }

    public function test_public_room_pages_show_placeholder_and_complete_details(): void
    {
        $room = $this->room();
        foreach (['/', '/rooms', '/rooms/'.$room->id] as $url) {
            $this->get($url)->assertOk()->assertSee('images/room-placeholder.svg', false)->assertSee('Room 1');
        }
        $this->get('/rooms/'.$room->id)->assertOk()->assertSee('Single Room')->assertSee('12 sqm')
            ->assertSee('3,500')->assertSee('Wi-Fi')->assertSee('A bright room with a study area.')->assertSee('Apply to Rent');
        $this->assertFileExists(public_path('images/room-placeholder.svg'));
    }

    public function test_occupied_room_without_optional_fields_still_renders_details(): void
    {
        $room = $this->room(['status' => 'occupied', 'size_sqm' => null, 'amenities' => null, 'description' => null]);
        $this->get('/rooms/'.$room->id)->assertOk()->assertSee('Occupied')->assertSee('images/room-placeholder.svg', false)
            ->assertDontSee('sqm')->assertDontSee('Apply to Rent');
    }

    public function test_uploaded_photos_take_priority_on_public_admin_and_tenant_room_views(): void
    {
        $room = $this->room(['photo' => 'images/my-room.jpg']);
        foreach (['/', '/rooms', '/rooms/'.$room->id] as $url) {
            $this->get($url)->assertOk()->assertSee('images/my-room.jpg', false)->assertDontSee('images/room-placeholder.svg', false);
        }
        $admin = new User(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'test-owner-password']);
        $admin->is_admin = true;
        $admin->save();
        $this->actingAs($admin)->get('/admin/rooms/'.$room->id)->assertOk()->assertSee('images/my-room.jpg', false)->assertDontSee('images/room-placeholder.svg', false);
        $tenant = User::create(['name' => 'Tenant', 'email' => 'tenant@example.test', 'password' => 'test-tenant-password']);
        Tenancy::create(['user_id' => $tenant->id, 'room_id' => $room->id, 'move_in_date' => today(), 'monthly_rent_cents' => 350000]);
        $this->actingAs($tenant)->get('/tenant/my-room')->assertOk()->assertSee('images/my-room.jpg', false)->assertDontSee('images/room-placeholder.svg', false);
    }
}
