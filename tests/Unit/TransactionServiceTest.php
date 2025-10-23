<?php

namespace Tests\Unit;

use App\Exceptions\InsufficientFundsException;
use App\Exceptions\InvalidAccountException;
use App\Interfaces\Repositories\AccountRepositoryInterface;
use App\Interfaces\Repositories\TransactionRepositoryInterface;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use App\Services\AccountService;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\CreatesApplication;

class TransactionServiceTest extends BaseTestCase
{
    use CreatesApplication;

    private TransactionService $transactionService;
    private $accountServiceMock;
    private $transactionRepositoryMock;
    private $accountRepositoryMock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->accountServiceMock = Mockery::mock(AccountService::class);
        $this->transactionRepositoryMock = Mockery::mock(TransactionRepositoryInterface::class);
        $this->accountRepositoryMock = Mockery::mock(AccountRepositoryInterface::class);

        $this->app->instance(AccountService::class, $this->accountServiceMock);
        $this->app->instance(TransactionRepositoryInterface::class, $this->transactionRepositoryMock);
        $this->app->instance(AccountRepositoryInterface::class, $this->accountRepositoryMock);

        $this->transactionService = new TransactionService(
            $this->accountServiceMock,
            $this->transactionRepositoryMock,
            $this->accountRepositoryMock
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /**
     * Test successful deposit.
     */
    public function test_deposit_success(): void
    {
        $user = new User(['id' => 1, 'name' => 'Test User', 'email' => 'test@example.com']);
        $account = new Account([
            'id' => 1,
            'user_id' => 1,
            'account_number' => '1234567890',
            'balance' => 100.00,
            'status' => 'active'
        ]);
        $account->setRelation('user', $user);
        $account->id = 1; // Ensure ID is set

        $lockedAccount = new Account([
            'id' => 1,
            'user_id' => 1,
            'account_number' => '1234567890',
            'balance' => 100.00,
            'status' => 'active'
        ]);
        $lockedAccount->id = 1; // Ensure ID is set

        $expectedTransaction = new Transaction([
            'id' => 1,
            'transaction_id' => 'test-uuid',
            'account_id' => 1,
            'type' => 'deposit',
            'amount' => 50.00,
            'balance_before' => 100.00,
            'balance_after' => 150.00,
            'description' => 'Test deposit',
            'status' => 'completed'
        ]);

        $this->accountServiceMock
            ->shouldReceive('lockAccount')
            ->once()
            ->with(1)
            ->andReturn($lockedAccount);

        $this->transactionRepositoryMock
            ->shouldReceive('create')
            ->once()
            ->with(Mockery::on(function ($data) {
                return $data['account_id'] === 1
                    && $data['type'] === 'deposit'
                    && $data['amount'] === 50.00
                    && $data['balance_before'] === 100.00  // Fixed: should be float, not string
                    && $data['balance_after'] === 150.00
                    && $data['description'] === 'Test deposit'
                    && $data['status'] === 'completed'
                    && isset($data['transaction_id']);
            }))
            ->andReturn($expectedTransaction);

        $this->accountRepositoryMock
            ->shouldReceive('updateBalance')
            ->once()
            ->with($lockedAccount, 150.00);

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(function ($callback) {
                return $callback();
            });

        $result = $this->transactionService->deposit($account, 50.00, 'Test deposit');

        $this->assertInstanceOf(Transaction::class, $result);
        $this->assertEquals($expectedTransaction, $result);
    }

    /**
     * Test deposit fails with negative amount.
     */
    public function test_deposit_fails_with_negative_amount(): void
    {
        $account = new Account(['id' => 1, 'balance' => 100.00, 'status' => 'active']);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Deposit amount must be greater than zero.');

        $this->transactionService->deposit($account, -50.00, 'Invalid deposit');
    }

    /**
     * Test deposit fails with inactive account.
     */
    public function test_deposit_fails_with_inactive_account(): void
    {
        $account = new Account(['id' => 1, 'balance' => 100.00, 'status' => 'inactive']);

        $this->expectException(InvalidAccountException::class);
        $this->expectExceptionMessage('Account is not active.');

        $this->transactionService->deposit($account, 50.00, 'Test deposit');
    }

    /**
     * Test successful transfer.
     */
    public function test_transfer_success(): void
    {
        $fromAccount = new Account([
            'id' => 1,
            'account_number' => '1111111111',
            'balance' => 500.00,
            'status' => 'active'
        ]);
        $fromAccount->id = 1; // Ensure ID is set

        $toAccount = new Account([
            'id' => 2,
            'account_number' => '2222222222',
            'balance' => 200.00,
            'status' => 'active'
        ]);
        $toAccount->id = 2; // Ensure ID is set

        $lockedFromAccount = new Account([
            'id' => 1,
            'account_number' => '1111111111',
            'balance' => 500.00,
            'status' => 'active'
        ]);

        $lockedToAccount = new Account([
            'id' => 2,
            'account_number' => '2222222222',
            'balance' => 200.00,
            'status' => 'active'
        ]);

        $debitTransaction = new Transaction([
            'id' => 1,
            'type' => 'transfer_out',
            'amount' => 100.00,
            'balance_after' => 400.00
        ]);

        $creditTransaction = new Transaction([
            'id' => 2,
            'type' => 'transfer_in',
            'amount' => 100.00,
            'balance_after' => 300.00
        ]);

        $this->accountRepositoryMock
            ->shouldReceive('lockMultipleForUpdate')
            ->once()
            ->with([1, 2])
            ->andReturn(\Illuminate\Database\Eloquent\Collection::make([
                1 => $lockedFromAccount,
                2 => $lockedToAccount
            ]));

        $this->transactionRepositoryMock
            ->shouldReceive('create')
            ->twice()
            ->andReturn($debitTransaction, $creditTransaction);

        $this->accountRepositoryMock
            ->shouldReceive('updateBalance')
            ->twice()
            ->with(Mockery::anyOf($lockedFromAccount, $lockedToAccount), Mockery::type('float'));

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(function ($callback) {
                return $callback();
            });

        $result = $this->transactionService->transfer($fromAccount, $toAccount, 100.00, 'Test transfer');

        $this->assertIsArray($result);
        $this->assertArrayHasKey('debit_transaction', $result);
        $this->assertArrayHasKey('credit_transaction', $result);
    }

    /**
     * Test transfer fails with insufficient funds.
     */
    public function test_transfer_fails_with_insufficient_funds(): void
    {
        $fromAccount = new Account([
            'id' => 1,
            'account_number' => '1111111111',
            'balance' => 50.00,
            'status' => 'active'
        ]);
        $fromAccount->id = 1; // Ensure ID is set

        $toAccount = new Account([
            'id' => 2,
            'account_number' => '2222222222',
            'balance' => 200.00,
            'status' => 'active'
        ]);
        $toAccount->id = 2; // Ensure ID is set

        $lockedFromAccount = new Account([
            'id' => 1,
            'account_number' => '1111111111',
            'balance' => 50.00,
            'status' => 'active'
        ]);

        $lockedToAccount = new Account([
            'id' => 2,
            'account_number' => '2222222222',
            'balance' => 200.00,
            'status' => 'active'
        ]);

        $this->accountRepositoryMock
            ->shouldReceive('lockMultipleForUpdate')
            ->once()
            ->with([1, 2])
            ->andReturn(\Illuminate\Database\Eloquent\Collection::make([
                1 => $lockedFromAccount,
                2 => $lockedToAccount
            ]));

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(function ($callback) {
                return $callback();
            });

        $this->expectException(InsufficientFundsException::class);
        $this->expectExceptionMessage('Insufficient funds. Available balance: 50');

        $this->transactionService->transfer($fromAccount, $toAccount, 100.00, 'Test transfer');
    }

    /**
     * Test transfer fails when transferring to same account.
     */
    public function test_transfer_fails_same_account(): void
    {
        $account = new Account([
            'id' => 1,
            'account_number' => '1111111111',
            'balance' => 500.00,
            'status' => 'active'
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot transfer to the same account.');

        $this->transactionService->transfer($account, $account, 100.00, 'Test transfer');
    }

    /**
     * Test getPaginatedTransactionHistory method.
     */
    public function test_get_paginated_transaction_history(): void
    {
        $account = new Account(['id' => 1]);
        $expectedResult = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 10);

        $this->transactionRepositoryMock
            ->shouldReceive('getAccountHistoryPaginated')
            ->once()
            ->with($account, 10)
            ->andReturn($expectedResult);

        $result = $this->transactionService->getPaginatedTransactionHistory($account, 10);

        $this->assertEquals($expectedResult, $result);
    }

    /**
     * Test getTransactionHistory method.
     */
    public function test_get_transaction_history(): void
    {
        $account = new Account(['id' => 1]);
        $expectedResult = \Illuminate\Database\Eloquent\Collection::make(['transaction1', 'transaction2']);

        $this->transactionRepositoryMock
            ->shouldReceive('getAccountHistory')
            ->once()
            ->with($account, 50)
            ->andReturn($expectedResult);

        $result = $this->transactionService->getTransactionHistory($account, 50);

        $this->assertEquals($expectedResult, $result);
    }

    /**
     * Test formatDepositSuccessMessage method.
     */
    public function test_format_deposit_success_message(): void
    {
        $transaction = new Transaction([
            'id' => 1,
            'type' => 'deposit',
            'amount' => 150.75,
            'status' => 'completed'
        ]);

        $result = $this->transactionService->formatDepositSuccessMessage($transaction);

        $this->assertEquals('Deposit of $150.75 completed successfully!', $result);
    }

    /**
     * Test formatTransferSuccessMessage method.
     */
    public function test_format_transfer_success_message(): void
    {
        $debitTransaction = new Transaction([
            'id' => 1,
            'type' => 'transfer_out',
            'amount' => 250.50,
            'status' => 'completed'
        ]);

        $creditTransaction = new Transaction([
            'id' => 2,
            'type' => 'transfer_in',
            'amount' => 250.50,
            'status' => 'completed'
        ]);

        $result = [
            'debit_transaction' => $debitTransaction,
            'credit_transaction' => $creditTransaction,
        ];

        $message = $this->transactionService->formatTransferSuccessMessage($result);

        $this->assertEquals('Transfer of $250.50 completed successfully!', $message);
    }
}
