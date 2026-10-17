<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_get_only_their_own_accounts(): void
    {
        $user = User::factory()->create();
        Account::factory()->count(3)->create(['user_id' => $user->id]);
        Account::factory()->create(); // حساب مستخدم آخر

        $this->actingAs($user, 'sanctum')->getJson('/api/accounts')
            ->assertOk()->assertJsonCount(3);
    }

    public function test_unauthenticated_user_cannot_access_accounts(): void
    {
        $this->getJson('/api/accounts')->assertUnauthorized();
    }

    public function test_index_returns_plain_array_with_decrypted_password(): void
    {
        $user = User::factory()->create();
        Account::factory()->create(['user_id' => $user->id, 'password' => 'MyP@ss123']);

        $this->actingAs($user, 'sanctum')->getJson('/api/accounts')
            ->assertOk()
            ->assertJsonStructure([['id', 'platform_name', 'username', 'password']])
            ->assertJsonPath('0.password', 'MyP@ss123');
    }

    public function test_password_is_encrypted_at_rest_not_plain_or_hashed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->postJson('/api/accounts', [
            'platform_name' => 'GitHub', 'username' => 'me@x.com', 'password' => 'MyP@ss123',
        ])->assertCreated()->assertJsonPath('account.password', 'MyP@ss123');

        $raw = DB::table('accounts')->value('password');
        $this->assertNotSame('MyP@ss123', $raw);
        $this->assertStringNotContainsString('$2y$', $raw);
    }

    public function test_store_rejects_duplicate_account(): void
    {
        $user = User::factory()->create();
        $payload = ['platform_name' => 'GitHub', 'username' => 'me@x.com', 'password' => 'p'];

        $this->actingAs($user, 'sanctum')->postJson('/api/accounts', $payload)->assertCreated();
        $this->actingAs($user, 'sanctum')->postJson('/api/accounts', $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('username');
    }

    public function test_user_can_update_own_account(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user, 'sanctum')->putJson("/api/accounts/{$account->id}", ['password' => 'new-pass'])
            ->assertOk()->assertJsonPath('account.password', 'new-pass');
    }

    public function test_user_cannot_update_or_delete_another_users_account(): void
    {
        $user = User::factory()->create();
        $foreign = Account::factory()->create();

        $this->actingAs($user, 'sanctum')->putJson("/api/accounts/{$foreign->id}", ['username' => 'hacked'])
            ->assertNotFound();
        $this->actingAs($user, 'sanctum')->deleteJson("/api/accounts/{$foreign->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('accounts', ['id' => $foreign->id]);
    }

    public function test_user_can_delete_own_account(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user, 'sanctum')->deleteJson("/api/accounts/{$account->id}")->assertOk();
        $this->assertDatabaseMissing('accounts', ['id' => $account->id]);
    }

    public function test_search_filters_and_treats_wildcards_literally(): void
    {
        $user = User::factory()->create();
        Account::factory()->create(['user_id' => $user->id, 'platform_name' => 'GitHub', 'username' => 'a']);
        Account::factory()->create(['user_id' => $user->id, 'platform_name' => 'Google', 'username' => 'b']);

        $this->actingAs($user, 'sanctum')->getJson('/api/accounts?search=git')->assertJsonCount(1);
        $this->actingAs($user, 'sanctum')->getJson('/api/accounts?search=%25')->assertJsonCount(0);
    }
}
