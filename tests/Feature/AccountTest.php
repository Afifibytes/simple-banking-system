<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Helpers\BankingTestHelper;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase, BankingTestHelper;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBankingServices();
    }

    public function test_user_can_create_account(): void
    {
        $user = User::factory()->create();

        $account = $this->accountService->createAccount($user);

        $this->assertNotNull($account);
        $this->assertEquals($user->id, $account->user_id);
        $this->assertEquals(10, strlen($account->account_number));
        $this->assertEquals(0.00, $account->balance);
        $this->assertEquals('active', $account->status);
    }

    public function test_account_number_is_unique(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $account1 = $this->accountService->createAccount($user1);
        $account2 = $this->accountService->createAccount($user2);

        $this->assertNotEquals($account1->account_number, $account2->account_number);
    }

    public function test_account_number_starts_with_one(): void
    {
        $user = User::factory()->create();
        $account = $this->accountService->createAccount($user);

        $this->assertEquals('1', substr($account->account_number, 0, 1));
    }

    public function test_can_get_account_by_number(): void
    {
        $user = User::factory()->create();
        $account = $this->accountService->createAccount($user);

        $foundAccount = $this->accountService->getAccountByNumber($account->account_number);

        $this->assertNotNull($foundAccount);
        $this->assertEquals($account->id, $foundAccount->id);
    }

    public function test_cannot_get_inactive_account_by_number(): void
    {
        $user = User::factory()->create();
        $account = $this->accountService->createAccount($user);
        $account->update(['status' => 'suspended']);

        $foundAccount = $this->accountService->getAccountByNumber($account->account_number);

        $this->assertNull($foundAccount);
    }
}

