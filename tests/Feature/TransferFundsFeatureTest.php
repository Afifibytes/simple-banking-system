<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Helpers\BankingAssertions;
use Tests\Helpers\BankingTestHelper;
use Tests\TestCase;

class TransferFundsFeatureTest extends TestCase
{
    use RefreshDatabase, BankingTestHelper, BankingAssertions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBankingServices();
    }

    /**
     * Test successful money transfer via web interface (happy path).
     */
    public function test_user_can_transfer_money_successfully_via_web(): void
    {
        [$senderUser, $senderAccount, $receiverUser, $receiverAccount] = $this->createTransferAccounts(500.00, 100.00);

        $this->actingAs($senderUser);

        $transferAmount = 150.00;
        $response = $this->post(route('transfer.store'), [
            'to_account_number' => $receiverAccount->account_number,
            'amount' => $transferAmount,
            'description' => 'Test transfer payment'
        ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('success');

        $this->assertTransferBalances($senderAccount, $receiverAccount, 350.00, 250.00); // 500-150, 100+150
        $this->assertTransferTransactionsCreated($senderAccount, $receiverAccount, $transferAmount);
    }

    /**
     * Test successful money transfer via API (happy path).
     */
    public function test_user_can_transfer_money_successfully_via_api(): void
    {
        [$senderUser, $senderAccount, $receiverUser, $receiverAccount] = $this->createTransferAccounts(1000.00, 200.00);

        $this->actingAs($senderUser);

        $transferAmount = 250.00;
        $response = $this->postJson('/api/transactions/transfer', [
            'to_account_number' => $receiverAccount->account_number,
            'amount' => $transferAmount,
            'description' => 'API test transfer'
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'message',
            'debit_transaction' => [
                'id', 'transaction_id', 'type', 'amount', 'balance_before', 'balance_after', 'status'
            ],
            'credit_transaction' => [
                'id', 'transaction_id', 'type', 'amount', 'balance_before', 'balance_after', 'status'
            ]
        ]);

        $this->assertDatabaseHas('accounts', [
            'id' => $senderAccount->id,
            'balance' => 750.00 // 1000 - 250
        ]);

        $this->assertDatabaseHas('accounts', [
            'id' => $receiverAccount->id,
            'balance' => 450.00 // 200 + 250
        ]);
    }

    /**
     * Test transfer failure when amount exceeds sender's balance.
     */
    public function test_transfer_fails_when_amount_exceeds_balance_via_web(): void
    {
        [$senderUser, $senderAccount, $receiverUser, $receiverAccount] = $this->createTransferAccounts(100.00, 50.00);

        $this->actingAs($senderUser);

        $response = $this->post(route('transfer.store'), [
            'to_account_number' => $receiverAccount->account_number,
            'amount' => 200.00,
            'description' => 'Insufficient funds test'
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('accounts', [
            'id' => $senderAccount->id,
            'balance' => 100.00 // Unchanged
        ]);

        $this->assertDatabaseHas('accounts', [
            'id' => $receiverAccount->id,
            'balance' => 50.00 // Unchanged
        ]);

        $this->assertDatabaseMissing('transactions', [
            'account_id' => $senderAccount->id,
            'type' => 'transfer_out',
            'amount' => 200.00
        ]);
    }

    /**
     * Test transfer failure when amount exceeds sender's balance via API.
     */
    public function test_transfer_fails_when_amount_exceeds_balance_via_api(): void
    {
        [$senderUser, $senderAccount, $receiverUser, $receiverAccount] = $this->createTransferAccounts(75.00, 25.00);

        $this->actingAs($senderUser);

        $response = $this->postJson('/api/transactions/transfer', [
            'to_account_number' => $receiverAccount->account_number,
            'amount' => 100.00,
            'description' => 'API insufficient funds test'
        ]);

        $response->assertStatus(400);
        $response->assertJsonStructure([
            'message',
            'error'
        ]);

        $this->assertDatabaseHas('accounts', [
            'id' => $senderAccount->id,
            'balance' => 75.00 // Unchanged
        ]);

        $this->assertDatabaseHas('accounts', [
            'id' => $receiverAccount->id,
            'balance' => 25.00 // Unchanged
        ]);
    }

    /**
     * Test transfer failure when transferring to same account.
     */
    public function test_transfer_fails_when_transferring_to_same_account(): void
    {
        [$user, $account] = $this->createAuthenticatedUserWithAccount(500.00);

        $response = $this->post(route('transfer.store'), [
            'to_account_number' => $account->account_number,
            'amount' => 100.00,
            'description' => 'Self transfer test'
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('accounts', [
            'id' => $account->id,
            'balance' => 500.00 // Unchanged
        ]);
    }

    /**
     * Test transfer failure when destination account doesn't exist.
     */
    public function test_transfer_fails_when_destination_account_not_found(): void
    {
        [$senderUser, $senderAccount] = $this->createAuthenticatedUserWithAccount(300.00);

        $response = $this->post(route('transfer.store'), [
            'to_account_number' => '9999999999', // Non-existent account number
            'amount' => 50.00,
            'description' => 'Invalid account test'
        ]);

        $response->assertSessionHasErrors(['to_account_number']);

        $this->assertDatabaseHas('accounts', [
            'id' => $senderAccount->id,
            'balance' => 300.00 // Unchanged
        ]);
    }

    /**
     * Test transfer requires authentication.
     */
    public function test_transfer_requires_authentication(): void
    {
        $response = $this->post(route('transfer.store'), [
            'to_account_number' => '1234567890',
            'amount' => 100.00,
            'description' => 'Unauthenticated test'
        ]);

        $response->assertRedirect(route('login'));
    }
}
