<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_creates_new_accounts(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->postJson('/api/accounts/sync', ['accounts' => [
            ['platform_name' => 'GitHub', 'username' => 'a', 'password' => 'p1'],
            ['platform_name' => 'Google', 'username' => 'b', 'password' => 'p2'],
        ]])->assertOk()->assertJsonCount(2, 'accounts');

        $this->assertDatabaseCount('accounts', 2);
    }

    public function test_sync_twice_does_not_duplicate(): void
    {
        $user = User::factory()->create();
        $payload = ['accounts' => [['platform_name' => 'GitHub', 'username' => 'a', 'password' => 'p1']]];

        $this->actingAs($user, 'sanctum')->postJson('/api/accounts/sync', $payload)->assertOk();
        $payload['accounts'][0]['password'] = 'changed';
        $this->actingAs($user, 'sanctum')->postJson('/api/accounts/sync', $payload)->assertOk();

        $this->assertDatabaseCount('accounts', 1);
        $this->assertSame('changed', Account::first()->password);
    }

    public function test_sync_with_id_renames_instead_of_duplicating(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create(['user_id' => $user->id, 'platform_name' => 'GitHub', 'username' => 'old']);

        $this->actingAs($user, 'sanctum')->postJson('/api/accounts/sync', ['accounts' => [
            ['id' => $account->id, 'platform_name' => 'GitHub', 'username' => 'new', 'password' => 'p'],
        ]])->assertOk();

        $this->assertDatabaseCount('accounts', 1);
        $this->assertSame('new', $account->fresh()->username);
    }

    public function test_sync_cannot_overwrite_another_users_account_by_id(): void
    {
        $user = User::factory()->create();
        $foreign = Account::factory()->create(['username' => 'victim']);

        $this->actingAs($user, 'sanctum')->postJson('/api/accounts/sync', ['accounts' => [
            ['id' => $foreign->id, 'platform_name' => 'X', 'username' => 'attacker', 'password' => 'p'],
        ]])->assertOk();

        $this->assertSame('victim', $foreign->fresh()->username);
        $this->assertDatabaseCount('accounts', 2);
    }

    public function test_sync_rejects_more_than_500_accounts(): void
    {
        $user = User::factory()->create();
        $accounts = array_fill(0, 501, ['platform_name' => 'a', 'username' => 'b', 'password' => 'c']);

        $this->actingAs($user, 'sanctum')->postJson('/api/accounts/sync', ['accounts' => $accounts])
            ->assertUnprocessable();
    }
}
