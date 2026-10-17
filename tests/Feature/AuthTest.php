<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('auth');
    }

    public function test_user_can_register_and_receives_token(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Israa',
            'email' => 'israa@example.com',
            'password' => 'secret1234',
        ])->assertCreated()->assertJsonStructure(['token', 'user' => ['id', 'email']]);
    }

    public function test_registered_user_can_login_with_same_password(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Israa', 'email' => 'israa@example.com', 'password' => 'secret1234',
        ]);

        $this->postJson('/api/login', ['email' => 'israa@example.com', 'password' => 'secret1234'])
            ->assertOk()->assertJsonStructure(['token']);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create(['email' => 'a@example.com']);

        $this->postJson('/api/login', ['email' => 'a@example.com', 'password' => 'wrong-password'])
            ->assertUnauthorized();
    }

    public function test_register_validates_input(): void
    {
        $this->postJson('/api/register', ['email' => 'not-an-email', 'password' => '123'])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_logout_revokes_the_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('t')->plainTextToken;

        $this->withToken($token)->postJson('/api/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => 'x@example.com', 'password' => 'bad-password'])
                ->assertUnauthorized();
        }

        $this->postJson('/api/login', ['email' => 'x@example.com', 'password' => 'bad-password'])
            ->assertStatus(429);
    }

    public function test_protected_route_without_accept_header_returns_401_not_500(): void
    {
        $this->get('/api/accounts')->assertUnauthorized();
    }
}
