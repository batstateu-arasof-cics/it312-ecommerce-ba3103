<?php

namespace Tests\Feature\Users;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function registerData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], $overrides);
    }

    // ---- Login / logout ----

    public function test_login_page_loads(): void
    {
        $this->get(route('login'))->assertOk();
    }

    public function test_user_can_log_in_with_correct_credentials(): void
    {
        $user = User::factory()->create(['email' => 'login@example.com']);

        $this->post(route('login'), ['email' => 'login@example.com', 'password' => 'password'])
            ->assertRedirect(route('catalog.index'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_a_wrong_password(): void
    {
        User::factory()->create(['email' => 'login@example.com']);

        $this->post(route('login'), ['email' => 'login@example.com', 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_requires_email_and_password(): void
    {
        $this->post(route('login'), [])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_user_can_log_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('logout'))->assertRedirect(route('catalog.index'));

        $this->assertGuest();
    }

    public function test_logged_in_user_is_redirected_away_from_the_login_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('login'))->assertRedirect();
    }

    // ---- Register ----

    public function test_register_page_loads(): void
    {
        $this->get(route('register'))->assertOk();
    }

    public function test_user_can_register_and_is_logged_in_as_a_customer(): void
    {
        $this->post(route('register'), $this->registerData())
            ->assertRedirect(route('catalog.index'));

        $this->assertDatabaseHas('users', ['email' => 'new@example.com', 'role' => 'customer']);
        $this->assertAuthenticated();
    }

    public function test_registered_password_is_stored_hashed(): void
    {
        $this->post(route('register'), $this->registerData());

        $user = User::where('email', 'new@example.com')->first();

        $this->assertNotSame('password123', $user->password);
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_register_rejects_an_email_that_is_already_taken(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $countBefore = User::count();

        $this->post(route('register'), $this->registerData(['email' => 'taken@example.com']))
            ->assertSessionHasErrors('email');

        $this->assertSame($countBefore, User::count());
    }

    public function test_register_rejects_a_mismatched_password_confirmation(): void
    {
        $this->post(route('register'), $this->registerData(['password_confirmation' => 'different123']))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
    }

    public function test_register_rejects_a_short_password(): void
    {
        $this->post(route('register'), $this->registerData(['password' => 'short', 'password_confirmation' => 'short']))
            ->assertSessionHasErrors('password');
    }

    // ---- Admin middleware ----

    public function test_customer_cannot_open_the_admin_area(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_guest_is_redirected_from_the_admin_area_to_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }
}