<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Helpers\BankingAssertions;
use Tests\Helpers\BankingTestHelper;
use Tests\TestCase;

class DepositFeatureTest extends TestCase
{
    use RefreshDatabase, BankingTestHelper, BankingAssertions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBankingServices();
    }

    /**
     * Test successful deposit via web interface (happy path).
     */
    public function test_user_can_make_deposit_successfully_via_web(): void
    {
        [$user, $account] = $this->createAuthenticatedUserWithAccount(100.00);

        $depositAmount = 250.00;
        $response = $this->post(route('deposit.store'), [
            'amount' => $depositAmount,
            'description' => 'Test deposit payment'
        ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('success');

        $this->assertAccountBalance($account, 350.00); // 100 + 250
        $this->assertTransactionCreated($account, 'deposit', $depositAmount);
    }

    /**
     * Test successful deposit via API (happy path).
     */
    public function test_user_can_make_deposit_successfully_via_api(): void
    {
        [$user, $account] = $this->createAuthenticatedUserWithAccount(50.00);

        $depositAmount = 175.50;
        $response = $this->postJson('/api/transactions/deposit', [
            'amount' => $depositAmount,
            'description' => 'API test deposit'
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'data' => [
                'id', 'transaction_id', 'type', 'amount', 'balance_before', 'balance_after', 'status'
            ]
        ]);

        $responseData = $response->json('data');
        $this->assertEquals('deposit', $responseData['type']);
        $this->assertEquals($depositAmount, $responseData['amount']);
        $this->assertEquals(50.00, $responseData['balance_before']);
        $this->assertEquals(225.50, $responseData['balance_after']);

        $this->assertAccountBalance($account, 225.50); // 50 + 175.50
    }

    /**
     * Test deposit failure with negative amount.
     */
    public function test_deposit_fails_with_negative_amount_via_web(): void
    {
        [$user, $account] = $this->createAuthenticatedUserWithAccount(100.00);

        $response = $this->post(route('deposit.store'), [
            'amount' => -50.00,
            'description' => 'Invalid negative deposit'
        ]);

        $response->assertSessionHasErrors(['amount']);

        $this->assertAccountBalance($account, 100.00); // Unchanged
        $this->assertTransactionNotCreated($account, 'deposit', -50.00);
    }

    /**
     * Test deposit failure with zero amount.
     */
    public function test_deposit_fails_with_zero_amount_via_api(): void
    {
        [$user, $account] = $this->createAuthenticatedUserWithAccount(200.00);

        $response = $this->postJson('/api/transactions/deposit', [
            'amount' => 0.00,
            'description' => 'Invalid zero deposit'
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['amount']);

        $this->assertAccountBalance($account, 200.00);
    }

    /**
     * Test deposit failure with amount exceeding maximum limit.
     */
    public function test_deposit_fails_with_amount_exceeding_maximum(): void
    {
        [$user, $account] = $this->createAuthenticatedUserWithAccount();

        $response = $this->post(route('deposit.store'), [
            'amount' => 1000001.00,
            'description' => 'Exceeds maximum limit'
        ]);

        $response->assertSessionHasErrors(['amount']);

        $this->assertDatabaseHas('accounts', [
            'id' => $account->id,
            'balance' => 0.00 // Unchanged
        ]);
    }

    /**
     * Test deposit failure with invalid amount format.
     */
    public function test_deposit_fails_with_invalid_amount_format(): void
    {
        [$user, $account] = $this->createAuthenticatedUserWithAccount();

        $response = $this->post(route('deposit.store'), [
            'amount' => 'invalid_amount',
            'description' => 'Invalid format test'
        ]);

        $response->assertSessionHasErrors(['amount']);

        $this->assertDatabaseHas('accounts', [
            'id' => $account->id,
            'balance' => 0.00 // Unchanged
        ]);
    }

    /**
     * Test deposit requires authentication.
     */
    public function test_deposit_requires_authentication(): void
    {
        $response = $this->post(route('deposit.store'), [
            'amount' => 100.00,
            'description' => 'Unauthenticated test'
        ]);

        $response->assertRedirect(route('login'));
    }

    /**
     * Test deposit requires user to have an account.
     */
    public function test_deposit_requires_user_to_have_account(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->post(route('deposit.store'), [
            'amount' => 100.00,
            'description' => 'No account test'
        ]);

        $response->assertRedirect(route('account.create'));
        $response->assertSessionHas('error');
    }
}
