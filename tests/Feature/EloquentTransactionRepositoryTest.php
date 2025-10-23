<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use App\Repositories\EloquentTransactionRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EloquentTransactionRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private EloquentTransactionRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new EloquentTransactionRepository();
    }

    /**
     * Test create method.
     */
    public function test_create(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create(['user_id' => $user->id]);

        $transactionData = [
            'transaction_id' => 'test-uuid-123',
            'account_id' => $account->id,
            'type' => 'deposit',
            'amount' => 100.00,
            'balance_before' => 0.00,
            'balance_after' => 100.00,
            'description' => 'Test deposit',
            'status' => 'completed'
        ];

        $transaction = $this->repository->create($transactionData);

        $this->assertInstanceOf(Transaction::class, $transaction);
        $this->assertDatabaseHas('transactions', [
            'transaction_id' => 'test-uuid-123',
            'account_id' => $account->id,
            'type' => 'deposit',
            'amount' => 100.00,
            'balance_before' => 0.00,
            'balance_after' => 100.00,
            'description' => 'Test deposit',
            'status' => 'completed'
        ]);
    }

    /**
     * Test getAccountHistory method.
     */
    public function test_get_account_history(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create(['user_id' => $user->id]);

        $transaction1 = Transaction::factory()->create([
            'account_id' => $account->id,
            'type' => 'deposit',
            'amount' => 100.00,
            'created_at' => now()->subDays(2)
        ]);

        $transaction2 = Transaction::factory()->create([
            'account_id' => $account->id,
            'type' => 'transfer_out',
            'amount' => 50.00,
            'created_at' => now()->subDay()
        ]);

        $transaction3 = Transaction::factory()->create([
            'account_id' => $account->id,
            'type' => 'deposit',
            'amount' => 25.00,
            'created_at' => now()
        ]);

        $history = $this->repository->getAccountHistory($account, 10);

        $this->assertInstanceOf(Collection::class, $history);
        $this->assertCount(3, $history);

        $this->assertEquals($transaction3->id, $history->first()->id);
        $this->assertEquals($transaction1->id, $history->last()->id);
    }

    /**
     * Test getAccountHistoryPaginated method.
     */
    public function test_get_account_history_paginated(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create(['user_id' => $user->id]);

        Transaction::factory()->count(5)->create([
            'account_id' => $account->id
        ]);

        $paginatedHistory = $this->repository->getAccountHistoryPaginated($account, 3);

        $this->assertInstanceOf(LengthAwarePaginator::class, $paginatedHistory);
        $this->assertEquals(3, $paginatedHistory->perPage());
        $this->assertEquals(5, $paginatedHistory->total());
        $this->assertCount(3, $paginatedHistory->items());
    }

    /**
     * Test findOrFail method.
     */
    public function test_find_or_fail(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create(['user_id' => $user->id]);
        $transaction = Transaction::factory()->create([
            'account_id' => $account->id,
            'type' => 'deposit',
            'amount' => 100.00
        ]);

        $foundTransaction = $this->repository->findOrFail($transaction->id);

        $this->assertInstanceOf(Transaction::class, $foundTransaction);
        $this->assertEquals($transaction->id, $foundTransaction->id);
        $this->assertEquals($transaction->amount, $foundTransaction->amount);
    }

    /**
     * Test findByTransactionId method.
     */
    public function test_find_by_transaction_id(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create(['user_id' => $user->id]);
        $transaction = Transaction::factory()->create([
            'account_id' => $account->id,
            'transaction_id' => 'unique-transaction-id-123',
            'type' => 'deposit',
            'amount' => 100.00
        ]);

        $foundTransaction = $this->repository->findByTransactionId('unique-transaction-id-123');

        $this->assertInstanceOf(Transaction::class, $foundTransaction);
        $this->assertEquals($transaction->id, $foundTransaction->id);
        $this->assertEquals('unique-transaction-id-123', $foundTransaction->transaction_id);
    }

    /**
     * Test getAccountHistory with limit.
     */
    public function test_get_account_history_with_limit(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create(['user_id' => $user->id]);

        Transaction::factory()->count(10)->create([
            'account_id' => $account->id
        ]);

        $history = $this->repository->getAccountHistory($account, 5);

        $this->assertInstanceOf(Collection::class, $history);
        $this->assertCount(5, $history);
    }

    /**
     * Test that transactions are filtered by account.
     */
    public function test_transactions_filtered_by_account(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $account1 = Account::factory()->create(['user_id' => $user1->id]);
        $account2 = Account::factory()->create(['user_id' => $user2->id]);

        Transaction::factory()->count(3)->create(['account_id' => $account1->id]);
        Transaction::factory()->count(2)->create(['account_id' => $account2->id]);

        $account1History = $this->repository->getAccountHistory($account1, 10);
        $account2History = $this->repository->getAccountHistory($account2, 10);

        $this->assertCount(3, $account1History);
        $this->assertCount(2, $account2History);

        foreach ($account1History as $transaction) {
            $this->assertEquals($account1->id, $transaction->account_id);
        }

        foreach ($account2History as $transaction) {
            $this->assertEquals($account2->id, $transaction->account_id);
        }
    }
}
