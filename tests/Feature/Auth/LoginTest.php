<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_redirects_guests_to_login(): void
    {
        $this->get('/dashboard')
            ->assertRedirect('/login');
    }

    public function test_unregistered_email_cannot_authenticate(): void
    {
        $response = $this->post('/login', [
            'email' => 'unknown@example.com',
            'password' => 'password',
        ]);

        $response->assertInvalid([
            'password' => 'Email atau password tidak sesuai.',
        ]);
        $this->assertGuest();
    }

    public function test_incorrect_password_cannot_authenticate(): void
    {
        $user = $this->createUser();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'incorrect-password',
        ]);

        $response->assertInvalid([
            'password' => 'Email atau password tidak sesuai.',
        ]);
        $this->assertGuest();
    }

    public function test_email_without_domain_suffix_can_authenticate(): void
    {
        $user = $this->createUser();

        $this->post('/login', [
            'email' => 'admin@perusahaan',
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_malformed_email_is_rejected_with_a_validation_message(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@',
            'password' => 'password',
        ]);

        $response->assertInvalid([
            'email' => 'Format email tidak valid. Contoh: nama@perusahaan.',
        ]);
        $this->assertGuest();
    }

    public function test_valid_credentials_authenticate_and_redirect_to_dashboard(): void
    {
        $user = $this->createUser();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    private function createUser(): User
    {
        $role = Role::create([
            'name' => 'Project Manager',
            'description' => 'Project manager role',
        ]);

        return User::factory()->create([
            'role_id' => $role->id,
            'email' => 'admin@perusahaan',
        ]);
    }
}
