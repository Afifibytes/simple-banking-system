<?php

namespace Tests\Helpers;

use App\Exceptions\DepositFailedException;
use App\Exceptions\InvalidAccountException;
use App\Models\User;
use App\Services\AccountService;
use App\Services\TransactionService;

trait BankingTestHelper
{
    protected AccountService $accountService;
    protected TransactionService $transactionService;
    
    /**
     * Set up banking services for tests.
     */
    protected function setUpBankingServices(): void
    {
        $this->accountService = app(AccountService::class);
        $this->transactionService = app(TransactionService::class);
    }

    /**
     * Create a user with an account and optional initial balance.
     *
     * @param float $initialBalance
     * @param string $status
     * @return array [User, Account]
     * @throws DepositFailedException
     * @throws InvalidAccountException
     */
    protected function createUserWithAccount(float $initialBalance = 0, string $status = 'active'): array
    {
        $user = User::factory()->create();
        $account = $this->accountService->createAccount($user);
        
        if ($status !== 'active') {
            $account->update(['status' => $status]);
        }
        
        if ($initialBalance > 0) {
            $this->transactionService->deposit($account, $initialBalance, 'Initial deposit');
        }
        
        return [$user, $account];
    }

    /**
     * Create two users with accounts for transfer testing.
     *
     * @param float $senderBalance
     * @param float $receiverBalance
     * @return array [senderUser, senderAccount, receiverUser, receiverAccount]
     * @throws DepositFailedException
     * @throws InvalidAccountException
     */
    protected function createTransferAccounts(float $senderBalance = 500.00, float $receiverBalance = 100.00): array
    {
        [$senderUser, $senderAccount] = $this->createUserWithAccount($senderBalance);
        [$receiverUser, $receiverAccount] = $this->createUserWithAccount($receiverBalance);
        
        return [$senderUser, $senderAccount, $receiverUser, $receiverAccount];
    }

    /**
     * Create an authenticated user with account for testing.
     *
     * @param float $initialBalance
     * @return array [User, Account]
     * @throws DepositFailedException
     * @throws InvalidAccountException
     */
    protected function createAuthenticatedUserWithAccount(float $initialBalance = 0): array
    {
        [$user, $account] = $this->createUserWithAccount($initialBalance);
        $this->actingAs($user);
        
        return [$user, $account];
    }
}
