<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use DatabaseTransactions;

    protected $connectionsToTransact = ['mysql'];

    public function test_registration_and_login_are_direct(): void
    {
        $email = 'new-user-'.uniqid().'@example.test';
        $password = 'secure-password-123';
        $this->post('/register', [
            'name' => 'Test Account',
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $this->post('/logout')->assertRedirect(route('login'));
        $this->post('/login', ['email' => $email, 'password' => $password])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_unauthenticated_api_requests_are_rejected(): void
    {
        $this->getJson('/api/transactions')
            ->assertUnauthorized();
    }
}
