<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function registrationData(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Juan Dela Cruz',
            'email' => 'juan@example.com',
            'contact_number' => '09123456789',
            'password' => 'test-password-123',
            'password_confirmation' => 'test-password-123',
            'terms' => '1',
        ], $overrides);
    }

    public function test_guests_can_open_registration_and_policy_pages(): void
    {
        $this->get('/register')->assertOk()->assertSee('Create your account')
            ->assertSee('name="terms"', false);
        $this->get('/login')->assertOk()->assertSee(route('register.create'), false);
        $this->get('/terms')->assertOk()->assertSee('Terms of Use');
        $this->get('/privacy')->assertOk()->assertSee('Privacy Policy');
    }

    public function test_registration_creates_user_hashes_password_and_logs_in(): void
    {
        $this->post('/register', $this->registrationData())->assertRedirect(route('home'));

        $user = User::where('email', 'juan@example.com')->firstOrFail();
        $this->assertSame('Juan Dela Cruz', $user->name);
        $this->assertSame('09123456789', $user->contact_number);
        $this->assertTrue(Hash::check('test-password-123', $user->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_requires_terms_acceptance(): void
    {
        $data = $this->registrationData();
        unset($data['terms']);
        $this->from('/register')->post('/register', $data)
            ->assertRedirect('/register')->assertSessionHasErrors(['terms'], null, 'register');
        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        User::create([
            'name' => 'Existing User',
            'email' => 'juan@example.com',
            'contact_number' => '09123456789',
            'password' => 'existing-password',
        ]);
        $this->from('/register')->post('/register', $this->registrationData())
            ->assertSessionHasErrors(['email'], null, 'register');
        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    public function test_registration_rejects_short_and_mismatched_passwords(): void
    {
        foreach ([
            ['password' => 'short', 'password_confirmation' => 'short'],
            ['password_confirmation' => 'different-password'],
        ] as $overrides) {
            $this->from('/register')->post('/register', $this->registrationData($overrides))
                ->assertSessionHasErrors(['password'], null, 'register');
        }
        $this->assertDatabaseCount('users', 0);
    }

    public function test_invalid_fields_return_errors_and_preserve_safe_input(): void
    {
        $this->from('/register')->post('/register', $this->registrationData([
            'name' => '', 'email' => 'invalid', 'contact_number' => '',
        ]))->assertRedirect('/register')
            ->assertSessionHasErrors(['name', 'email', 'contact_number'], null, 'register')
            ->assertSessionHasInput('email', 'invalid')
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation');
        $this->get('/register')->assertOk()->assertSee('Please correct the highlighted fields');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_preserves_the_intended_destination(): void
    {
        $this->withSession(['url.intended' => route('applications.create')])
            ->post('/register', $this->registrationData())
            ->assertRedirect(route('applications.create'));
        $this->assertAuthenticated();
    }

    public function test_authenticated_users_cannot_create_another_account(): void
    {
        $user = User::create([
            'name' => 'Existing User', 'email' => 'existing@example.com',
            'contact_number' => '09123456789', 'password' => 'existing-password',
        ]);
        $this->actingAs($user)->get('/register')->assertRedirect();
        $this->post('/register', $this->registrationData())->assertRedirect();
        $this->assertDatabaseCount('users', 1);
    }
}
