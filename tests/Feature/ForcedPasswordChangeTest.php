<?php

namespace Tests\\Feature;

use App\\Models\\User;
use Illuminate\\Foundation\\Testing\\RefreshDatabase;
use Illuminate\\Support\\Facades\\Hash;
use Tests\\TestCase;

class ForcedPasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    private function createTemporaryAdmin(): User
    {
        return User::create([
            'full_name' => 'Administrateur Test',
            'email' => 'admin-test@example.com',
            'password' => Hash::make('Temporary-Password-123!'),
            'role' => 'admin',
            'status' => 'active',
            'must_change_password' => true,
        ]);
    }

    public function test_temporary_password_login_redirects_to_mandatory_change(): void
    {
        $this->createTemporaryAdmin();

        $response = $this->post(route('login.store'), [
            'email' => 'admin-test@example.com',
            'password' => 'Temporary-Password-123!',
        ]);

        $response->assertRedirect(route('password.change.edit'));
        $this->assertAuthenticated();
    }

    public function test_user_with_temporary_password_cannot_open_dashboard(): void
    {
        $user = $this->createTemporaryAdmin();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('password.change.edit'));
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $user = $this->createTemporaryAdmin();

        $this->actingAs($user)
            ->from(route('password.change.edit'))
            ->post(route('password.change.update'), [
                'current_password' => 'Incorrect-Password-123!',
                'password' => 'New-Secure-Password-456!',
                'password_confirmation' => 'New-Secure-Password-456!',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue($user->fresh()->must_change_password);
    }

    public function test_successful_password_change_clears_mandatory_flag(): void
    {
        $user = $this->createTemporaryAdmin();

        $this->actingAs($user)
            ->post(route('password.change.update'), [
                'current_password' => 'Temporary-Password-123!',
                'password' => 'New-Secure-Password-456!',
                'password_confirmation' => 'New-Secure-Password-456!',
            ])
            ->assertRedirect(route('dashboard'));

        $user->refresh();

        $this->assertFalse($user->must_change_password);
        $this->assertTrue(Hash::check('New-Secure-Password-456!', $user->password));
        $this->assertFalse(Hash::check('Temporary-Password-123!', $user->password));
    }

    public function test_new_password_must_be_at_least_twelve_characters(): void
    {
        $user = $this->createTemporaryAdmin();

        $this->actingAs($user)
            ->from(route('password.change.edit'))
            ->post(route('password.change.update'), [
                'current_password' => 'Temporary-Password-123!',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue($user->fresh()->must_change_password);
    }
}
