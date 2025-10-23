<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Helpers\BankingAssertions;
use Tests\Helpers\BankingTestHelper;
use Tests\TestCase;

class BalanceInquiryFeatureTest extends TestCase
{
    use RefreshDatabase, BankingTestHelper, BankingAssertions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBankingServices();
    }

    /**
     * Test successful balance inquiry via dashboard (happy path).
     */
    public function test_user_can_view_balance_via_dashboard(): void
    {
        $user = User::factory()->create();
        $account = $this->accountService->createAccount($user);

        $this->transactionService->deposit($account, 500.00, 'Initial deposit');
        $this->transactionService->deposit($account, 250.00, 'Second deposit');

        $this->actingAs($user);

        $response = $this->get(route('dashboard'));

        $response->assertStatus(200);

        $response->assertSee('750'); // Total balance: 500 + 250
        $response->assertSee($account->account_number);

        $response->assertViewHas('account');
        $response->assertViewHas('transactions');

        $viewAccount = $response->viewData('account');
        $this->assertEquals(750.00, $viewAccount->balance);
        $this->assertEquals($account->id, $viewAccount->id);
    }

    /**
     * Test successful balance inquiry via API (happy path).
     */
    public function test_user_can_get_balance_via_api(): void
    {
        $user = User::factory()->create();
        $account = $this->accountService->createAccount($user);

        $this->transactionService->deposit($account, 1000.00, 'Initial deposit');
        $this->transactionService->deposit($account, 500.00, 'Bonus deposit');

        $this->actingAs($user);

        $response = $this->getJson('/api/account/balance');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'balance',
            'account_number',
            'currency'
        ]);

        $responseData = $response->json();
        $this->assertEquals(1500.00, $responseData['balance']); // 1000 + 500
        $this->assertEquals($account->account_number, $responseData['account_number']);
        $this->assertEquals('USD', $responseData['currency']);
    }

    /**
     * Test account information inquiry via API.
     */
    public function test_user_can_get_account_info_via_api(): void
    {
        $user = User::factory()->create();
        $account = $this->accountService->createAccount($user);

        $this->transactionService->deposit($account, 300.00, 'Test deposit');

        $this->actingAs($user);

        $response = $this->getJson('/api/account');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'id',
                'account_number',
                'balance',
                'status',
                'created_at',
                'updated_at'
            ]
        ]);

        $accountData = $response->json('data');
        $this->assertEquals($account->id, $accountData['id']);
        $this->assertEquals($account->account_number, $accountData['account_number']);
        $this->assertEquals(300.00, $accountData['balance']);
        $this->assertEquals('active', $accountData['status']);
    }

    /**
     * Test balance inquiry failure when user has no account.
     */
    public function test_balance_inquiry_fails_when_user_has_no_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = $this->get(route('dashboard'));

        $response->assertRedirect(route('account.create'));
        $response->assertSessionHas('warning');
    }

    /**
     * Test API balance inquiry failure when user has no account.
     */
    public function test_api_balance_inquiry_fails_when_user_has_no_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = $this->getJson('/api/account/balance');

        $response->assertStatus(404);
        $response->assertJsonStructure([
            'message'
        ]);
    }

    /**
     * Test balance inquiry requires authentication.
     */
    public function test_balance_inquiry_requires_authentication(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertRedirect(route('login'));
    }

    /**
     * Test API balance inquiry requires authentication.
     */
    public function test_api_balance_inquiry_requires_authentication(): void
    {
        $response = $this->getJson('/api/account/balance');

        $response->assertStatus(401);
    }

    /**
     * Test balance reflects recent transactions accurately.
     */
    public function test_balance_reflects_recent_transactions_accurately(): void
    {
        $user = User::factory()->create();
        $account = $this->accountService->createAccount($user);

        $otherUser = User::factory()->create();
        $otherAccount = $this->accountService->createAccount($otherUser);

        $this->transactionService->deposit($account, 1000.00, 'Initial deposit');
        $this->transactionService->deposit($account, 500.00, 'Second deposit');
        $this->transactionService->transfer($account, $otherAccount, 200.00, 'Transfer out');

        $expectedBalance = 1300.00;

        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('1300'); // Check for the balance value

        $apiResponse = $this->getJson('/api/account/balance');
        $apiResponse->assertStatus(200);
        $this->assertEquals($expectedBalance, $apiResponse->json('balance'));

        $this->assertDatabaseHas('accounts', [
            'id' => $account->id,
            'balance' => $expectedBalance
        ]);
    }

    /**
     * Test balance inquiry shows zero for new account.
     */
    public function test_balance_shows_zero_for_new_account(): void
    {
        $user = User::factory()->create();
        $this->accountService->createAccount($user);

        $this->actingAs($user);

        $response = $this->getJson('/api/account/balance');

        $response->assertStatus(200);
        $this->assertEquals(0.00, $response->json('balance'));

        $dashboardResponse = $this->get(route('dashboard'));
        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertSee('0');
    }
}
