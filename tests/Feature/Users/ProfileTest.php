<?php

namespace Tests\Feature\Users;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('account.edit'))->assertRedirect(route('login'));
    }

    public function test_profile_page_shows_the_current_details(): void
    {
        $user = User::factory()->create(['name' => 'Maria Santos']);

        $this->actingAs($user)->get(route('account.edit'))
            ->assertOk()
            ->assertSee('Maria Santos')
            ->assertSee($user->email);
    }

    public function test_user_can_update_name_and_email(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('account.update'), [
            'name' => 'New Name',
            'email' => 'new@example.com',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'New Name',
            'email' => 'new@example.com',
        ]);
    }

    public function test_user_can_keep_their_own_email(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('account.update'), [
            'name' => 'Same Email',
            'email' => $user->email,
        ])->assertSessionHasNoErrors();
    }

    public function test_email_already_used_by_someone_else_is_rejected(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)->put(route('account.update'), [
            'name' => $user->name,
            'email' => $other->email,
        ])->assertSessionHasErrors('email');

        $this->assertNotSame($other->email, $user->fresh()->email);
    }

    public function test_password_can_be_changed_with_the_correct_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('account.password'), [
            'current_password' => 'password',
            'password' => 'brandnewpass1',
            'password_confirmation' => 'brandnewpass1',
        ])->assertSessionHas('success');

        $this->assertTrue(Hash::check('brandnewpass1', $user->fresh()->password));
    }

    public function test_password_is_not_changed_when_current_password_is_wrong(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('account.password'), [
            'current_password' => 'not-the-password',
            'password' => 'brandnewpass1',
            'password_confirmation' => 'brandnewpass1',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_new_password_must_be_confirmed_and_long_enough(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('account.password'), [
            'current_password' => 'password',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors('password');
    }
}