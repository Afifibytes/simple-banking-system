<?php

namespace Tests\Helpers;

use App\Models\Account;

trait BankingAssertions
{
    /**
     * Assert that an account has the expected balance.
     */
    protected function assertAccountBalance(Account $account, float $expectedBalance): void
    {
        $this->assertDatabaseHas('accounts', [
            'id' => $account->id,
            'balance' => $expectedBalance
        ]);
    }
    
    /**
     * Assert that a transaction was created with the expected details.
     */
    protected function assertTransactionCreated(Account $account, string $type, float $amount, string $status = 'completed'): void
    {
        $this->assertDatabaseHas('transactions', [
            'account_id' => $account->id,
            'type' => $type,
            'amount' => $amount,
            'status' => $status
        ]);
    }
    
    /**
     * Assert that a transaction was NOT created.
     */
    protected function assertTransactionNotCreated(Account $account, string $type, float $amount): void
    {
        $this->assertDatabaseMissing('transactions', [
            'account_id' => $account->id,
            'type' => $type,
            'amount' => $amount
        ]);
    }
    
    /**
     * Assert that both debit and credit transactions were created for a transfer.
     */
    protected function assertTransferTransactionsCreated(Account $fromAccount, Account $toAccount, float $amount): void
    {
        $this->assertTransactionCreated($fromAccount, 'transfer_out', $amount);
        $this->assertTransactionCreated($toAccount, 'transfer_in', $amount);
    }
    
    /**
     * Assert that account balances are correct after a transfer.
     */
    protected function assertTransferBalances(Account $fromAccount, Account $toAccount, float $fromExpected, float $toExpected): void
    {
        $this->assertAccountBalance($fromAccount, $fromExpected);
        $this->assertAccountBalance($toAccount, $toExpected);
    }
}
