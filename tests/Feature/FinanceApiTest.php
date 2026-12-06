<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FinanceApiTest extends TestCase
{
    use DatabaseTransactions;

    protected $connectionsToTransact = ['mysql', 'finance'];

    public function test_dashboard_rejects_an_invalid_month(): void
    {
        $this->actingAsEmailVerified(User::factory()->create())
            ->getJson('/api/dashboard?month=2026-13')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['month']);
    }

    public function test_health_checks_the_finance_database_connection(): void
    {
        $this->actingAsEmailVerified(User::factory()->create())
            ->getJson('/api/health')
            ->assertOk()
            ->assertExactJson(['data' => ['status' => 'ok']]);
    }

    public function test_finance_data_is_private_to_the_authenticated_user(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $category = $this->actingAsEmailVerified($owner)->postJson('/api/categories', [
            'name' => 'Private test category',
            'type' => 'income',
        ])->assertCreated();
        $categoryId = $category->json('data.id');

        $transaction = $this->postJson('/api/transactions', [
            'categoryId' => $categoryId,
            'type' => 'income',
            'description' => 'Private test transaction',
            'amount' => 1000,
            'date' => '2026-01-15',
        ])->assertCreated();

        $this->postJson('/api/savings', [
            'name' => 'Private test goal',
            'targetAmount' => 5000,
            'savedAmount' => 0,
            'targetDate' => null,
        ])->assertCreated();

        $this->assertDatabaseHas('categories', [
            'id' => $categoryId,
            'user_id' => $owner->id,
        ], 'finance');

        $this->actingAsEmailVerified($otherUser)
            ->getJson('/api/dashboard?month=2026-01')
            ->assertOk()
            ->assertJsonPath('data.summary.balance', 0)
            ->assertJsonPath('data.summary.savingsTarget', 0);

        $this->getJson('/api/categories')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/transactions')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/savings')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/transactions/'.$transaction->json('data.id'))->assertNotFound();
    }

    private function actingAsEmailVerified(User $user): self
    {
        return $this->actingAs($user);
    }
}
