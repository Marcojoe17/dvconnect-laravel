<?php
namespace Tests\Feature;

use App\Models\Room;
use App\Models\Tenancy;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminMigrationTest extends TestCase
{
    public function test_admin_migration_rolls_back_and_reapplies_without_removing_tenant_records(): void
    {
        // An isolated database: rollback checks must never touch configured application data.
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));
        $user = User::create(['name' => 'Migration Test', 'email' => 'migration@example.test', 'password' => 'test-password']);
        $room = Room::create(['name' => 'Test Room', 'type' => 'single', 'price' => 4000, 'capacity' => 1, 'status' => 'available']);
        Tenancy::create(['user_id' => $user->id, 'room_id' => $room->id, 'move_in_date' => today(), 'monthly_rent_cents' => 400000]);
        $this->assertSame(0, Artisan::call('migrate:rollback', ['--step' => 1, '--force' => true]));
        $this->assertFalse(Schema::hasColumn('users', 'is_admin'));
        $this->assertFalse(Schema::hasColumn('tenancies', 'rental_application_id'));
        $this->assertSame(1, User::count());
        $this->assertSame(1, Tenancy::count());
        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));
        $this->assertTrue(Schema::hasColumn('users', 'is_admin'));
        $this->assertSame(1, Tenancy::count());
    }
}
