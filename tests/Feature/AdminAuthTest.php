<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_and_setup_pages_render_when_no_admin_exists(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSeeText('Admin sign in')
            ->assertSee(route('admin.register'));

        $this->get(route('admin.register'))
            ->assertOk()
            ->assertSeeText('Create the first administrator');
    }

    public function test_admin_registration_creates_the_first_admin_and_signs_them_in(): void
    {
        $response = $this->postJson(route('admin.register.store'), $this->registrationPayload());

        $response->assertOk();
        $response->assertJsonPath('redirect', route('admin.dashboard'));
        $this->assertAuthenticated();

        $admin = User::query()->sole();

        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertSame('owner@example.com', $admin->email);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeText('Admin dashboard');
    }

    public function test_normal_registration_creates_a_customer_even_when_no_admin_exists(): void
    {
        $response = $this->postJson(route('register.store'), [
            ...$this->registrationPayload(),
            'role' => 'admin',
        ]);

        $response->assertOk();
        $response->assertJsonPath('redirect', route('home'));
        $this->assertSame(UserRole::Customer, User::query()->sole()->role);

        $this->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_admin_registration_is_closed_once_an_admin_exists(): void
    {
        User::factory()->admin()->create();

        $this->get(route('admin.register'))
            ->assertRedirect(route('admin.login'));

        $this->postJson(route('admin.register.store'), $this->registrationPayload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertSame(1, User::query()->withTrashed()->where('role', UserRole::Admin)->count());
        $this->assertGuest();
    }

    public function test_admin_registration_stays_closed_after_the_admin_is_deleted(): void
    {
        User::factory()->admin()->create()->delete();

        $this->get(route('admin.register'))
            ->assertRedirect(route('admin.login'));

        $this->postJson(route('admin.register.store'), $this->registrationPayload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertSame(0, User::query()->where('role', UserRole::Admin)->count());
    }

    public function test_admin_can_sign_in_through_the_admin_login_page(): void
    {
        User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'password123',
        ]);

        $response = $this->postJson(route('admin.login.store'), [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ]);

        $response->assertOk();
        $response->assertJsonPath('redirect', route('admin.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_customer_cannot_sign_in_through_the_admin_login_page(): void
    {
        User::factory()->create([
            'email' => 'customer@example.com',
            'password' => 'password123',
        ]);

        $this->postJson(route('admin.login.store'), [
            'email' => 'customer@example.com',
            'password' => 'password123',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    public function test_suspended_admin_cannot_sign_in_through_the_admin_login_page(): void
    {
        User::factory()->admin()->suspended()->create([
            'email' => 'admin@example.com',
            'password' => 'password123',
        ]);

        $this->postJson(route('admin.login.store'), [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    public function test_admin_registration_rejects_invalid_input(): void
    {
        $this->postJson(route('admin.register.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);

        $this->assertGuest();
    }

    public function test_admin_login_rate_limits_repeated_failures(): void
    {
        User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'password123',
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson(route('admin.login.store'), [
                'email' => 'admin@example.com',
                'password' => 'wrong-password',
            ])->assertUnprocessable();
        }

        $this->postJson(route('admin.login.store'), [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Too many admin login attempts. Please try again later.');

        $this->assertGuest();
    }

    public function test_guest_visiting_admin_dashboard_is_redirected_to_admin_login(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    /**
     * @return array<string, string>
     */
    private function registrationPayload(): array
    {
        return [
            'name' => 'Vefiri Owner',
            'email' => 'owner@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];
    }
}
