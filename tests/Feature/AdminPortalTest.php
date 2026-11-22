<?php
namespace Tests\Feature;

use App\Models\{AdminNotification, Announcement, Bill, Expense, Inquiry, MaintenanceRequest, Payment, RentalApplication, Room, Tenancy, TenantNotification, User};
use App\Support\{AdminReports, Occupancy};
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Hash, Mail, Notification, Password, Storage};
use Tests\TestCase;

class AdminPortalTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $email = 'tenant@example.test', bool $admin = false): User
    {
        $user = new User(['name' => $admin ? 'Mrs. Evelyn' : 'Juan Dela Cruz', 'email' => $email, 'contact_number' => '09123456789', 'password' => 'initial-password']);
        $user->is_admin = $admin;
        $user->save();
        return $user;
    }
    private function admin(): User
    {
        $user = $this->user('admin@example.test', true);
        $this->actingAs($user);
        return $user;
    }
    private function room(int $capacity = 1): Room
    {
        return Room::create(['name' => 'Room '.(Room::count() + 1), 'type' => $capacity > 1 ? 'shared' : 'single', 'price' => 4000, 'capacity' => $capacity, 'status' => 'available']);
    }
    private function bill(Tenancy $tenancy): Bill
    {
        return $tenancy->bills()->create(['type' => 'rent', 'title' => 'Current Rent', 'period' => today()->startOfMonth(), 'due_date' => today()->addDays(5), 'amount_cents' => 400000]);
    }
    private function application(User $user, Room $room): RentalApplication
    {
        Storage::fake('local');
        Storage::disk('local')->put('valid-ids/test.png', 'private identity');
        return RentalApplication::create(['user_id' => $user->id, 'room_id' => $room->id, 'full_name' => $user->name, 'email' => $user->email,
            'contact_number' => '09123456789', 'emergency_contact' => 'Maria', 'move_in_date' => today(), 'valid_id_path' => 'valid-ids/test.png']);
    }
    private function pending(Bill $bill): Payment
    {
        return $bill->payments()->create(['method' => 'GCash', 'amount_cents' => 400000, 'reference_number' => 'REF-123', 'paid_on' => today(), 'pending_bill_id' => $bill->id]);
    }

    public function test_admin_pages_and_mutations_require_admin_access(): void
    {
        $urls = ['/admin', '/admin/rooms', '/admin/tenants', '/admin/payments', '/admin/applications', '/admin/maintenance', '/admin/reports', '/admin/expenses', '/admin/inquiries', '/admin/account', '/admin/notifications'];
        foreach ($urls as $url) { $this->get($url)->assertRedirect(route('login')); }
        $tenant = $this->user();
        $this->actingAs($tenant);
        foreach ($urls as $url) { $this->get($url)->assertForbidden(); }
        $this->post('/admin/rooms', [])->assertForbidden();
        $this->post('/admin/tenants/assign', [])->assertForbidden();
        $this->patch('/admin/account', [])->assertForbidden();
    }

    public function test_signup_cannot_grant_admin_and_console_promotion_is_explicit(): void
    {
        $this->post('/register', ['name' => 'Test User', 'email' => 'new@example.test', 'contact_number' => '09123456789',
            'password' => 'test-password', 'password_confirmation' => 'test-password', 'terms' => '1', 'is_admin' => '1'])->assertRedirect();
        $user = User::where('email', 'new@example.test')->firstOrFail();
        $this->assertFalse($user->is_admin);
        $this->artisan('dvconnect:admin', ['email' => 'new@example.test'])->assertSuccessful();
        $this->assertTrue($user->fresh()->is_admin);
        $this->artisan('dvconnect:admin', ['email' => 'missing@example.test'])->assertFailed();
    }

    public function test_admin_login_redirects_to_admin_dashboard(): void
    {
        $user = $this->user('admin@example.test', true);
        $this->post('/login', ['email' => $user->email, 'password' => 'initial-password'])->assertRedirect(route('admin.dashboard'));
    }

    public function test_all_admin_screens_render_with_connected_records(): void
    {
        $this->admin(); $tenant = $this->user(); $room = $this->room(2);
        $tenancy = Occupancy::assign($tenant->id, $room->id, today()->toDateString(), 400000);
        $bill = $this->bill($tenancy); $payment = $this->pending($bill);
        $application = $this->application($this->user('applicant@example.test'), $this->room());
        $repair = MaintenanceRequest::create(['tenancy_id' => $tenancy->id, 'issue_type' => 'Plumbing', 'subject' => 'Faucet', 'description' => 'Leaking']);
        $post = Announcement::create(['title' => 'Test announcement', 'body' => 'Details', 'published_at' => now(), 'bill_types' => ['rent']]);
        $inquiry = Inquiry::create(['full_name' => 'Guest', 'email' => 'guest@example.test', 'message' => 'Question']);
        AdminNotification::create(['title' => 'New Inquiry', 'body' => 'A question', 'route_name' => 'admin.inquiries.show', 'record_id' => $inquiry->id]);
        foreach ([
            '/admin', '/admin/rooms', '/admin/rooms/create', '/admin/rooms/'.$room->id, '/admin/rooms/'.$room->id.'/edit',
            '/admin/tenants', '/admin/tenants/create', '/admin/tenants/'.$tenant->id, '/admin/tenants/'.$tenant->id.'/edit', '/admin/rooms/'.$room->id.'/tenants', '/admin/tenants/assign?room='.$room->id,
            '/admin/applications', '/admin/applications/'.$application->id,
            '/admin/payments', '/admin/payments?room='.$room->id, '/admin/payments?tenant='.$tenant->id, '/admin/payments/online', '/admin/payments/history', '/admin/payments/record', '/admin/payments/'.$payment->id, '/admin/bills/new', '/admin/bills/'.$bill->id,
            '/admin/maintenance', '/admin/maintenance/'.$repair->id, '/admin/announcements', '/admin/announcements/new', '/admin/announcements/'.$post->id,
            '/admin/expenses', '/admin/expenses/new?type=water', '/admin/reports', '/admin/reports/rental', '/admin/reports/expenses', '/admin/reports/occupancy', '/admin/reports/overdue', '/admin/inquiries', '/admin/inquiries/'.$inquiry->id, '/admin/notifications', '/admin/account',
        ] as $url) { $this->get($url)->assertOk(); }
    }

    public function test_room_creation_editing_photos_and_safe_deletion(): void
    {
        Storage::fake('public'); $this->admin();
        $data = ['name' => 'New Room', 'type' => 'shared', 'price' => 3500, 'capacity' => 2, 'status' => 'available', 'amenities' => 'Bed, Wi-Fi', 'photo_upload' => UploadedFile::fake()->createWithContent('room.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jbt0AAAAASUVORK5CYII='))];
        $this->post('/admin/rooms', $data)->assertRedirect(); $room = Room::firstOrFail();
        $this->assertSame(['Bed', 'Wi-Fi'], $room->amenities);
        Storage::disk('public')->assertExists(substr($room->photo, 8));
        unset($data['photo_upload']);
        $this->put('/admin/rooms/'.$room->id, array_replace($data, ['name' => 'Renamed Room']))->assertRedirect();
        $this->assertSame('Renamed Room', $room->fresh()->name);
        $this->delete('/admin/rooms/'.$room->id)->assertRedirect(route('admin.rooms.index'));
        $this->assertDatabaseMissing('rooms', ['id' => $room->id]);
        Storage::disk('public')->assertMissing(substr($room->photo, 8));
    }

    public function test_room_history_capacity_and_occupied_status_are_protected(): void
    {
        $this->admin(); $room = $this->room(2);
        Occupancy::assign($this->user()->id, $room->id, today()->toDateString(), 400000);
        Occupancy::assign($this->user('second@example.test')->id, $room->id, today()->toDateString(), 400000);
        $data = ['name' => $room->name, 'type' => 'shared', 'price' => 4000, 'capacity' => 1, 'status' => 'occupied'];
        $this->from('/admin/rooms/'.$room->id.'/edit')->put('/admin/rooms/'.$room->id, $data)->assertSessionHasErrors('capacity');
        $this->put('/admin/rooms/'.$room->id, array_replace($data, ['capacity' => 2, 'status' => 'available']))->assertSessionHasErrors('capacity');
        $this->delete('/admin/rooms/'.$room->id)->assertSessionHasErrors('room');
        $this->assertDatabaseHas('rooms', ['id' => $room->id, 'capacity' => 2, 'status' => 'occupied']);
    }

    public function test_tenant_creation_assignment_ending_and_history_preservation(): void
    {
        $this->admin();
        $this->post('/admin/tenants', ['name' => 'New Tenant', 'email' => 'new@example.test', 'contact_number' => '09123456789', 'password' => 'initial-password', 'password_confirmation' => 'initial-password', 'is_admin' => true])->assertRedirect();
        $tenant = User::where('email', 'new@example.test')->firstOrFail(); $room = $this->room();
        $this->assertFalse($tenant->is_admin);
        $this->post('/admin/tenants/assign', ['user_id' => $tenant->id, 'room_id' => $room->id, 'move_in_date' => today()->toDateString(), 'monthly_rent' => '3500.25'])->assertRedirect();
        $tenancy = Tenancy::firstOrFail(); $bill = $this->bill($tenancy);
        $this->assertSame(350025, $tenancy->monthly_rent_cents);
        $this->assertSame('occupied', $room->fresh()->status);
        $this->post('/admin/tenancies/'.$tenancy->id.'/end')->assertRedirect();
        $this->assertNotNull($tenancy->fresh()->closed_at);
        $this->assertNull($tenant->fresh()->currentTenancy());
        $this->assertSame('available', $room->fresh()->status);
        $this->assertDatabaseHas('bills', ['id' => $bill->id]);
    }

    public function test_duplicate_tenancies_and_room_overbooking_are_rejected(): void
    {
        $this->admin(); $first = $this->user(); $second = $this->user('second@example.test');
        $room = $this->room(); $otherRoom = $this->room();
        Occupancy::assign($first->id, $room->id, today()->toDateString(), 400000);
        $data = ['user_id' => $second->id, 'room_id' => $room->id, 'move_in_date' => today()->toDateString(), 'monthly_rent' => '4000'];
        $this->from('/admin/tenants/assign')->post('/admin/tenants/assign', $data)->assertSessionHasErrors('room_id');
        $this->post('/admin/tenants/assign', array_replace($data, ['user_id' => $first->id, 'room_id' => $otherRoom->id]))->assertSessionHasErrors('user_id');
        $this->assertDatabaseCount('tenancies', 1);
    }

    public function test_identity_verification_approval_and_occupancy_are_separate(): void
    {
        $this->admin(); $tenant = $this->user(); $room = $this->room(); $application = $this->application($tenant, $room);
        $base = '/admin/applications/'.$application->id;
        $this->from($base)->post($base.'/review', ['decision' => 'approved'])->assertSessionHasErrors('application');
        $this->get($base.'/identity')->assertOk();
        $this->post($base.'/verify')->assertRedirect();
        $this->post($base.'/review', ['decision' => 'approved'])->assertRedirect();
        $this->assertDatabaseCount('tenancies', 0);
        $this->get($base)->assertOk()->assertSee('Record Approved Occupancy');
        $this->get('/admin/tenants/assign?application='.$application->id)->assertOk()->assertSee('Record Approved Occupancy');
        $this->post('/admin/tenants/assign', ['user_id' => $tenant->id, 'room_id' => $room->id, 'move_in_date' => today()->toDateString(), 'monthly_rent' => '4000', 'application_id' => $application->id])->assertRedirect();
        $this->assertDatabaseHas('tenancies', ['rental_application_id' => $application->id]);
        $this->post($base.'/review', ['decision' => 'declined'])->assertSessionHasErrors('application');
        $this->assertSame('approved', $application->fresh()->status);
    }

    public function test_verification_and_cash_recording_update_exact_balances_once(): void
    {
        $this->admin(); $tenant = $this->user(); $room = $this->room();
        $tenancy = Occupancy::assign($tenant->id, $room->id, today()->toDateString(), 400000);
        $bill = $this->bill($tenancy); $payment = $this->pending($bill);
        $this->post('/admin/payments/'.$payment->id.'/review', ['decision' => 'reject'])->assertRedirect();
        $this->assertSame(400000, $bill->fresh()->balance_cents);
        $this->post('/admin/payments/record', ['bill_id' => $bill->id, 'amount' => '1000.25', 'paid_on' => today()->toDateString(), 'received' => '1'])->assertRedirect();
        $this->assertSame(299975, $bill->fresh()->balance_cents);
        $pending = $bill->payments()->create(['amount_cents' => 299975, 'method' => 'GCash', 'paid_on' => today(), 'pending_bill_id' => $bill->id]);
        $this->post('/admin/payments/'.$pending->id.'/review', ['decision' => 'confirm'])->assertRedirect();
        $this->assertSame(0, $bill->fresh()->balance_cents);
        $this->post('/admin/payments/'.$pending->id.'/review', ['decision' => 'confirm'])->assertSessionHasErrors('payment');
    }

    public function test_billing_expenses_and_reports_count_confirmed_money_only(): void
    {
        $this->admin(); $tenant = $this->user(); $room = $this->room();
        $tenancy = Occupancy::assign($tenant->id, $room->id, today()->toDateString(), 400000);
        $this->post('/admin/bills', ['tenancy_id' => $tenancy->id, 'type' => 'rent', 'title' => 'Current Rent', 'period' => today()->format('Y-m'), 'due_date' => today()->toDateString(), 'amount' => '4000.50'])->assertRedirect();
        $bill = Bill::firstOrFail();
        $this->post('/admin/payments/record', ['bill_id' => $bill->id, 'amount' => '1000.25', 'paid_on' => today()->toDateString(), 'received' => '1'])->assertRedirect();
        $bill->payments()->create(['amount_cents' => 50000, 'method' => 'GCash', 'paid_on' => today(), 'pending_bill_id' => $bill->id]);
        $this->post('/admin/expenses', ['type' => 'water', 'billing_month' => today()->format('Y-m'), 'incurred_on' => today()->toDateString(), 'description' => 'Water bill', 'amount' => '250.10'])->assertRedirect();
        $report = AdminReports::annual(today()->year);
        $this->assertSame(100025, $report['income']); $this->assertSame(25010, $report['expenses']);
        $this->assertSame(75015, $report['net']); $this->assertSame(300025, $report['outstanding']);
        $this->get('/admin/reports')->assertOk()->assertSee('1,000.25')->assertSee('250.10');
    }

    public function test_maintenance_and_announcements_notify_selected_tenants(): void
    {
        $this->admin(); $first = $this->user(); $other = $this->user('other@example.test');
        $room = $this->room(); $otherRoom = $this->room();
        $tenancy = Occupancy::assign($first->id, $room->id, today()->toDateString(), 400000);
        Occupancy::assign($other->id, $otherRoom->id, today()->toDateString(), 400000);
        TenantNotification::query()->delete();
        $repair = MaintenanceRequest::create(['tenancy_id' => $tenancy->id, 'issue_type' => 'Plumbing', 'subject' => 'Leaking faucet', 'description' => 'Repair please']);
        $this->patch('/admin/maintenance/'.$repair->id, ['status' => 'resolved'])->assertRedirect();
        $this->assertNotNull($repair->fresh()->resolved_on);
        $this->post('/admin/announcements', ['title' => 'Room-only reminder', 'body' => 'Keep the room clean', 'room_id' => $room->id, 'bill_types' => ['rent', 'water']])->assertRedirect();
        $this->assertDatabaseCount('tenant_notifications', 2);
        $this->assertSame(0, TenantNotification::where('user_id', $other->id)->count());
        $this->actingAs($first)->get('/tenant/announcements')->assertOk()->assertSee('Room-only reminder')->assertSee('type=rent', false);
        $this->actingAs($other)->get('/tenant/announcements')->assertOk()->assertDontSee('Room-only reminder');
    }

    public function test_guest_replies_are_saved_without_claiming_email_was_sent(): void
    {
        $this->admin(); Mail::fake();
        $inquiry = Inquiry::create(['full_name' => 'Guest', 'email' => 'guest@example.test', 'message' => 'Question']);
        $this->from('/admin/inquiries/'.$inquiry->id)->post('/admin/inquiries/'.$inquiry->id.'/reply', ['body' => 'Please contact us.'])->assertRedirect()->assertSessionHas('status', 'Reply saved. No email was sent; contact this guest by email or phone.');
        $this->assertDatabaseHas('inquiry_replies', ['inquiry_id' => $inquiry->id, 'emailed_at' => null]); Mail::assertNothingSent();
        config(['mail.default' => 'log']);
        $this->post('/admin/inquiries/'.$inquiry->id.'/reply', ['body' => 'Another reply', 'send_email' => '1'])->assertSessionHasErrors('send_email');
        $this->assertDatabaseCount('inquiry_replies', 1);
    }

    public function test_admin_notification_reads_belong_to_each_admin(): void
    {
        $first = $this->admin(); $second = $this->user('second-admin@example.test', true);
        $notification = AdminNotification::create(['title' => 'New Application', 'body' => 'Details']);
        $this->patch('/admin/notifications/'.$notification->id.'/read')->assertRedirect();
        $this->assertDatabaseHas('admin_notification_reads', ['admin_notification_id' => $notification->id, 'user_id' => $first->id]);
        $this->assertDatabaseMissing('admin_notification_reads', ['admin_notification_id' => $notification->id, 'user_id' => $second->id]);
    }

    public function test_admin_account_password_and_setup_links(): void
    {
        Notification::fake(); $admin = $this->admin(); $tenant = $this->user();
        $this->from('/admin/account')->patch('/admin/account', ['name' => 'Evelyn Updated', 'email' => 'updated@example.test', 'contact_number' => '09999999999', 'boarding_house_name' => 'DVConnect Dacsville', 'is_admin' => false])->assertRedirect();
        $this->assertTrue($admin->fresh()->is_admin);
        $this->assertDatabaseHas('site_settings', ['boarding_house_name' => 'DVConnect Dacsville']);
        $this->put('/admin/account/password', ['current_password' => 'wrong', 'password' => 'new-password', 'password_confirmation' => 'new-password'])->assertSessionHasErrors(['current_password'], null, 'password');
        $this->put('/admin/account/password', ['current_password' => 'initial-password', 'password' => 'new-password', 'password_confirmation' => 'new-password'])->assertRedirect();
        $this->assertTrue(Hash::check('new-password', $admin->fresh()->password));
        $this->post('/admin/tenants/'.$tenant->id.'/invite')->assertRedirect(); Notification::assertSentTo($tenant, ResetPassword::class);
    }

    public function test_password_reset_requires_one_time_token_and_cannot_change_role(): void
    {
        $tenant = $this->user(); $token = Password::createToken($tenant);
        $this->get('/forgot-password')->assertOk(); $this->get('/reset-password/'.$token.'?email='.$tenant->email)->assertOk();
        $data = ['token' => $token, 'email' => $tenant->email, 'password' => 'reset-password', 'password_confirmation' => 'reset-password', 'is_admin' => true];
        $this->post('/reset-password', array_replace($data, ['token' => 'invalid']))->assertSessionHasErrors('email');
        $this->post('/reset-password', $data)->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('reset-password', $tenant->fresh()->password)); $this->assertFalse($tenant->fresh()->is_admin);
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
    }

    public function test_scheduled_assignment_can_be_cancelled_without_waiting_for_move_in(): void
    {
        $this->admin(); $tenant = $this->user(); $room = $this->room();
        $tenancy = Occupancy::assign($tenant->id, $room->id, today()->addMonth()->toDateString(), 400000);
        $this->assertSame('scheduled', $tenancy->occupancy_status);
        $this->assertNull($tenant->fresh()->currentTenancy());
        $this->post('/admin/tenancies/'.$tenancy->id.'/end')->assertRedirect();
        $this->assertSame('cancelled', $tenancy->fresh()->occupancy_status);
        $this->assertNull($tenancy->fresh()->end_date);
        $this->assertSame('available', $room->fresh()->status);
    }

    public function test_private_admin_documents_are_not_available_to_tenant_accounts(): void
    {
        $tenant = $this->user(); $room = $this->room();
        $application = $this->application($tenant, $room);
        $tenancy = Occupancy::assign($tenant->id, $room->id, today()->toDateString(), 400000);
        $bill = $this->bill($tenancy); $payment = $this->pending($bill);
        Storage::disk('local')->put('payment-proofs/test.pdf', 'private receipt');
        $payment->update(['proof_path' => 'payment-proofs/test.pdf']);
        $this->actingAs($tenant)->get('/admin/applications/'.$application->id.'/identity')->assertForbidden();
        $this->get('/admin/payments/'.$payment->id.'/proof')->assertForbidden();
        $this->post('/admin/payments/'.$payment->id.'/review', ['decision' => 'confirm'])->assertForbidden();
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_public_inquiries_and_applications_generate_admin_notifications(): void
    {
        $room = $this->room();
        $this->post('/contact', ['full_name' => 'Guest', 'email' => 'guest@example.test', 'message' => 'A question', 'room_id' => $room->id])->assertRedirect();
        $this->assertDatabaseHas('admin_notifications', ['title' => 'New Room Inquiry']);
        Storage::fake('local'); $user = $this->user();
        $this->actingAs($user)->post('/apply', ['full_name' => $user->name, 'email' => $user->email,
            'contact_number' => '09123456789', 'emergency_contact' => 'Maria', 'room_id' => $room->id,
            'move_in_date' => today()->toDateString(),
            'valid_id' => UploadedFile::fake()->createWithContent('id.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jbt0AAAAASUVORK5CYII=')),
        ])->assertRedirect(route('applications.submitted'));
        $this->assertDatabaseHas('admin_notifications', ['title' => 'New Rental Application']);
    }

}
