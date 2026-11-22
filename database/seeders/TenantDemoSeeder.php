<?php
namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Bill;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\TenantNotification;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TenantDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Tenant demo data can only be installed in local/testing environments.');
        }
        if (User::where('email', 'tenant@example.test')->exists()) {
            $this->command?->warn('Demo account already exists; no data was changed.');
            return;
        }
        DB::transaction(function () {
            $user = User::create(['name' => 'Juan Dela Cruz', 'email' => 'tenant@example.test',
                'contact_number' => '09123456789', 'emergency_contact' => 'Maria Dela Cruz', 'password' => 'demo-password-123']);
            $room = Room::create(['name' => 'Demo Room 3', 'type' => 'family', 'price' => 4000,
                'capacity' => 3, 'status' => 'occupied', 'amenities' => ['Bed', 'Closet', 'Electric Fan', 'Wi-Fi', 'Study Table']]);
            $tenancy = Tenancy::create(['user_id' => $user->id, 'room_id' => $room->id,
                'move_in_date' => today()->subMonths(4), 'monthly_rent_cents' => 400000]);
            foreach ([3, 2, 1, 0] as $offset) {
                $period = today()->startOfMonth()->subMonths($offset);
                $bill = Bill::create(['tenancy_id' => $tenancy->id, 'type' => 'rent',
                    'title' => $period->format('F Y').' Rent', 'period' => $period,
                    'due_date' => $period->copy()->day(25), 'amount_cents' => 400000]);
                if ($offset > 0) {
                    Payment::create(['bill_id' => $bill->id, 'amount_cents' => 400000, 'method' => 'Cash',
                        'paid_on' => $period->copy()->day(20), 'status' => 'confirmed']);
                }
            }
            foreach (['water' => 25000, 'electricity' => 80000] as $type => $amount) {
                Bill::create(['tenancy_id' => $tenancy->id, 'type' => $type, 'title' => ucfirst($type).' Bill',
                    'period' => today()->startOfMonth(), 'due_date' => today()->addDays(10), 'amount_cents' => $amount]);
            }
            MaintenanceRequest::create(['tenancy_id' => $tenancy->id, 'issue_type' => 'Plumbing',
                'subject' => 'Leaking faucet', 'description' => 'The bathroom faucet keeps dripping.', 'status' => 'pending']);
            MaintenanceRequest::create(['tenancy_id' => $tenancy->id, 'issue_type' => 'Broken Light',
                'subject' => 'Bathroom light', 'description' => 'The bathroom light stopped working.',
                'status' => 'resolved', 'resolved_on' => today()->subDays(3)]);
            Announcement::create(['room_id' => $room->id, 'title' => 'Keep the common areas clean',
                'body' => 'Please clean up after using shared spaces and keep the walkways clear.', 'published_at' => now()]);
            Announcement::create(['room_id' => $room->id, 'title' => 'Curfew reminder',
                'body' => 'Please follow the quiet hours agreed with the owner.', 'published_at' => now()->subDay()]);
            TenantNotification::create(['user_id' => $user->id, 'title' => 'Rent Due Reminder',
                'body' => 'Your current rent bill is available. Open Rental Payments to view its due date.']);
            TenantNotification::create(['user_id' => $user->id, 'title' => 'Payment Confirmed',
                'body' => 'Your previous rent payments have been recorded.']);
        });
        $this->command?->info('Demo ready: tenant@example.test / demo-password-123 (local demo only).');
    }
}
