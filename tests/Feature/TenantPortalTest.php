<?php
namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Bill;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\TenantNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantPortalTest extends TestCase
{
    use RefreshDatabase;

    private function tenant(string $email = 'tenant@example.test'): array
    {
        $user = User::create(['name' => 'Juan Dela Cruz', 'email' => $email,
            'contact_number' => '09123456789', 'password' => 'initial-password']);
        $room = Room::create(['name' => 'Room '.$user->id, 'type' => 'family', 'price' => 4000, 'capacity' => 3, 'status' => 'occupied', 'amenities' => ['Bed']]);
        $tenancy = Tenancy::create(['user_id' => $user->id, 'room_id' => $room->id, 'move_in_date' => today()->subMonth(), 'monthly_rent_cents' => 400000]);
        $bill = Bill::create(['tenancy_id' => $tenancy->id, 'type' => 'rent', 'title' => 'Current Rent', 'period' => today()->startOfMonth(), 'due_date' => today()->addDays(5), 'amount_cents' => 400000]);
        return [$user, $tenancy, $bill];
    }

    public function test_portal_requires_login(): void
    {
        foreach (['/tenant', '/tenant/my-room', '/tenant/payments', '/tenant/payment-history', '/tenant/maintenance', '/tenant/announcements', '/tenant/notifications', '/tenant/profile'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
        $this->post('/tenant/maintenance', [])->assertRedirect(route('login'));
        $this->patch('/tenant/profile', [])->assertRedirect(route('login'));
    }

    public function test_all_tenant_screens_render_and_login_uses_portal(): void
    {
        [$user, $tenancy, $bill] = $this->tenant();
        $this->post('/login', ['email' => $user->email, 'password' => 'initial-password'])->assertRedirect(route('tenant.dashboard'));
        foreach (['/tenant', '/tenant/my-room', '/tenant/payments', '/tenant/payment-history', '/tenant/maintenance', '/tenant/maintenance/new', '/tenant/announcements', '/tenant/notifications', '/tenant/profile', '/tenant/bills/'.$bill->id, '/tenant/bills/'.$bill->id.'/method', '/tenant/bills/'.$bill->id.'/pay?method=GCash', '/tenant/bills/'.$bill->id.'/pay?method=Cash'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/tenant/my-room')->assertSee($tenancy->room->name);
    }

    public function test_unassigned_users_see_empty_state_and_cannot_submit_maintenance(): void
    {
        $user = User::create(['name' => 'Applicant', 'email' => 'applicant@example.test', 'password' => 'some-password']);
        $this->actingAs($user)->get('/tenant')->assertOk()->assertSee('No room assigned yet');
        $this->get('/tenant/my-room')->assertOk()->assertSee('No room assigned yet');
        $this->get('/tenant/payments')->assertOk()->assertSee('No bills have been issued');
        $this->post('/tenant/maintenance', ['subject' => 'Injected room', 'tenancy_id' => 1])->assertForbidden();
    }

    public function test_online_payment_is_private_pending_and_confirmed_only_by_owner_review(): void
    {
        Storage::fake('local');
        [$user, $tenancy, $bill] = $this->tenant();
        $response = $this->actingAs($user)->post('/tenant/bills/'.$bill->id.'/pay', [
            'method' => 'GCash', 'amount_paid' => '4000.00', 'reference_number' => 'REF-123',
            'paid_on' => today()->toDateString(), 'proof' => UploadedFile::fake()->create('receipt.pdf', 10, 'application/pdf'),
            'status' => 'confirmed', 'amount_cents' => 1,
        ]);
        $payment = Payment::firstOrFail();
        $response->assertRedirect(route('tenant.payments.submitted', $payment));
        $this->assertSame('pending', $payment->status);
        $this->assertSame(400000, $payment->amount_cents);
        $this->assertSame(400000, $bill->fresh()->balance_cents);
        Storage::disk('local')->assertExists($payment->proof_path);
        $this->get(route('tenant.payments.submitted', $payment))->assertOk();
        $this->get(route('tenant.payments.proof', $payment))->assertOk();
        $this->get('/tenant/payment-history')->assertOk()->assertSee('Pending');
        $payment->review(true);
        $this->assertSame(0, $bill->fresh()->balance_cents);
        $this->assertSame('paid', $bill->fresh()->status);
        $this->assertNull($payment->pending_bill_id);
        $this->get('/tenant')->assertOk()->assertSee('4,000.00');
    }

    public function test_cash_payments_do_not_require_a_receipt_and_rejection_allows_resubmission(): void
    {
        [$user, $tenancy, $bill] = $this->tenant();
        $data = ['method' => 'Cash', 'amount_paid' => '1000.50', 'paid_on' => today()->toDateString()];
        $this->actingAs($user)->post('/tenant/bills/'.$bill->id.'/pay', $data)->assertRedirect();
        $payment = Payment::firstOrFail();
        $this->assertSame(100050, $payment->amount_cents);
        $payment->review(false);
        $this->assertSame(400000, $bill->fresh()->balance_cents);
        $this->post('/tenant/bills/'.$bill->id.'/pay', $data)->assertRedirect();
        $this->assertDatabaseCount('payments', 2);
        Payment::latest('id')->first()->review(true);
        $this->assertSame(299950, $bill->fresh()->balance_cents);
    }

    public function test_duplicate_overpayment_and_invalid_online_submissions_are_rejected(): void
    {
        [$user, $tenancy, $bill] = $this->tenant();
        $data = ['method' => 'Cash', 'amount_paid' => '4000', 'paid_on' => today()->toDateString()];
        $this->actingAs($user)->from('/tenant/bills/'.$bill->id.'/pay?method=Cash');
        $this->post('/tenant/bills/'.$bill->id.'/pay', array_replace($data, ['amount_paid' => '4000.01']))->assertSessionHasErrors('amount_paid');
        $this->post('/tenant/bills/'.$bill->id.'/pay', array_replace($data, ['method' => 'GCash']))->assertSessionHasErrors(['reference_number', 'proof']);
        $this->post('/tenant/bills/'.$bill->id.'/pay', array_replace($data, ['amount_paid' => '1.001']))->assertSessionHasErrors('amount_paid');
        $this->post('/tenant/bills/'.$bill->id.'/pay', $data)->assertRedirect();
        $this->post('/tenant/bills/'.$bill->id.'/pay', $data)->assertSessionHasErrors('amount_paid');
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_tenants_cannot_access_other_users_bills_files_requests_or_notifications(): void
    {
        Storage::fake('local');
        [$owner, $tenancy, $bill] = $this->tenant('owner@example.test');
        [$other] = $this->tenant('other@example.test');
        Storage::disk('local')->put('payment-proofs/private.pdf', 'private');
        $payment = Payment::create(['bill_id' => $bill->id, 'amount_cents' => 10000, 'method' => 'Cash', 'paid_on' => today(), 'proof_path' => 'payment-proofs/private.pdf']);
        $request = MaintenanceRequest::create(['tenancy_id' => $tenancy->id, 'issue_type' => 'Other', 'subject' => 'Secret request', 'description' => 'Private', 'photo_path' => 'maintenance-photos/private.jpg']);
        $notification = TenantNotification::create(['user_id' => $owner->id, 'title' => 'Private', 'body' => 'Private message']);
        $this->actingAs($other);
        foreach (['/tenant/bills/'.$bill->id, '/tenant/bills/'.$bill->id.'/method', '/tenant/bills/'.$bill->id.'/pay?method=Cash', '/tenant/payments/submitted/'.$payment->id, '/tenant/payments/'.$payment->id.'/proof', '/tenant/maintenance/'.$request->id, '/tenant/maintenance/'.$request->id.'/submitted', '/tenant/maintenance/'.$request->id.'/photo'] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->post('/tenant/bills/'.$bill->id.'/pay', [])->assertNotFound();
        $this->patch('/tenant/notifications/'.$notification->id.'/read')->assertNotFound();
        $this->get('/tenant/maintenance')->assertDontSee('Secret request');
    }

    public function test_maintenance_is_assigned_server_side_and_produces_notification(): void
    {
        [$user, $tenancy] = $this->tenant();
        $this->actingAs($user)->post('/tenant/maintenance', [
            'issue_type' => 'Plumbing', 'subject' => 'Leaking faucet', 'description' => 'Please repair it.',
            'tenancy_id' => 999, 'status' => 'resolved',
        ])->assertRedirect();
        $record = MaintenanceRequest::firstOrFail();
        $this->assertSame($tenancy->id, $record->tenancy_id);
        $this->assertSame('pending', $record->status);
        $this->get(route('tenant.maintenance.submitted', $record))->assertOk()->assertSee('Request Submitted');
        $this->get(route('tenant.maintenance.show', $record))->assertOk()->assertSee('Leaking faucet');
        $this->get('/tenant/notifications')->assertOk()->assertSee('Maintenance Request Submitted');
        $notification = TenantNotification::firstOrFail();
        $this->patch(route('tenant.notifications.read', $notification))->assertRedirect();
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_profile_and_password_updates_validate_and_do_not_allow_account_takeover(): void
    {
        [$user] = $this->tenant();
        [$other] = $this->tenant('other@example.test');
        $data = ['name' => 'Updated Name', 'email' => $other->email, 'contact_number' => '09999999999'];
        $this->actingAs($user)->from('/tenant/profile')->patch('/tenant/profile', $data)->assertSessionHasErrors(['email'], null, 'profile');
        $this->patch('/tenant/profile', array_replace($data, ['email' => 'new@example.test', 'emergency_contact' => 'Maria', 'id' => $other->id]))->assertRedirect(route('tenant.profile'));
        $this->assertSame('new@example.test', $user->fresh()->email);
        $this->assertSame('other@example.test', $other->fresh()->email);
        $this->put('/tenant/password', ['current_password' => 'wrong', 'password' => 'updated-password', 'password_confirmation' => 'updated-password'])->assertSessionHasErrors(['current_password'], null, 'password');
        $this->put('/tenant/password', ['current_password' => 'initial-password', 'password' => 'updated-password', 'password_confirmation' => 'updated-password'])->assertRedirect(route('tenant.profile'));
        $this->assertTrue(Hash::check('updated-password', $user->fresh()->password));
    }

    public function test_announcements_are_limited_to_published_global_or_current_room_posts(): void
    {
        [$user, $tenancy] = $this->tenant();
        [$other, $otherTenancy] = $this->tenant('other@example.test');
        foreach ([['Global announcement', null, now()], ['Room announcement', $tenancy->room_id, now()], ['Other room secret', $otherTenancy->room_id, now()], ['Future secret', null, now()->addDay()]] as [$title, $roomId, $published]) {
            Announcement::create(['title' => $title, 'body' => 'Details', 'room_id' => $roomId, 'published_at' => $published]);
        }
        $this->actingAs($user)->get('/tenant/announcements')->assertOk()->assertSee('Global announcement')->assertSee('Room announcement')->assertDontSee('Other room secret')->assertDontSee('Future secret');
    }
}
