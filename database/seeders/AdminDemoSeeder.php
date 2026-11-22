<?php
namespace Database\Seeders;

use App\Models\AdminNotification;
use App\Models\Expense;
use App\Models\Inquiry;
use App\Models\RentalApplication;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdminDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) { throw new \RuntimeException('Admin demo data is restricted to local/testing environments.'); }
        if (User::where('email', 'admin@example.test')->exists()) { $this->command?->warn('Admin demo already exists; nothing was changed.'); return; }
        $this->call(TenantDemoSeeder::class);
        DB::transaction(function () {
            $admin = new User(['name' => 'Mrs. Evelyn', 'email' => 'admin@example.test', 'contact_number' => '09123456789', 'password' => 'admin-demo-password-123']);
            $admin->is_admin = true;
            $admin->save();
            $applicant = User::firstOrCreate(['email' => 'applicant@example.test'], ['name' => 'Ana Villanueva', 'contact_number' => '09161112222', 'password' => 'applicant-demo-password-123']);
            $room = Room::create(['name' => 'Demo Shared Room', 'type' => 'shared', 'price' => 3500, 'capacity' => 2, 'status' => 'available', 'amenities' => ['Bed', 'Wi-Fi']]);
            Storage::disk('local')->put('valid-ids/admin-demo.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jbt0AAAAASUVORK5CYII='));
            $application = RentalApplication::create(['user_id' => $applicant->id, 'room_id' => $room->id, 'full_name' => $applicant->name,
                'email' => $applicant->email, 'contact_number' => '09161112222', 'emergency_contact' => 'Demo Contact', 'move_in_date' => today(),
                'valid_id_path' => 'valid-ids/admin-demo.png', 'message' => 'Demo application. The attached image is a synthetic placeholder, not a real ID.']);
            $inquiry = Inquiry::create(['room_id' => $room->id, 'full_name' => 'Demo Guest', 'email' => 'guest@example.test', 'message' => 'Is this room still available?']);
            foreach (['water' => 25000, 'electricity' => 80000, 'other' => 15000] as $type => $amount) {
                Expense::create(['type' => $type, 'billing_month' => today()->startOfMonth(), 'incurred_on' => today(), 'description' => 'Demo '.Expense::TYPES[$type], 'amount_cents' => $amount]);
            }
            AdminNotification::create(['title' => 'New Rental Application', 'body' => 'Ana Villanueva submitted a demo application.', 'route_name' => 'admin.applications.show', 'record_id' => $application->id]);
            AdminNotification::create(['title' => 'New Room Inquiry', 'body' => 'A demo guest asked about the shared room.', 'route_name' => 'admin.inquiries.show', 'record_id' => $inquiry->id]);
        });
        $this->command?->info('Admin demo ready: admin@example.test / admin-demo-password-123 (local development only).');
    }
}
