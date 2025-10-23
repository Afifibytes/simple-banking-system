<?php

namespace App\Repositories;

use App\Interfaces\Repositories\TransactionRepositoryInterface;
use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentTransactionRepository extends EloquentRepository implements TransactionRepositoryInterface
{
    /**
     * Get the model class name.
     */
    protected function model(): string
    {
        return Transaction::class;
    }

    /**
     * Find a transaction by transaction ID.
     */
    public function findByTransactionId(string $transactionId): ?Transaction
    {
        return $this->findFirstBy('transaction_id', $transactionId);
    }

    /**
     * Get transaction history for an account.
     */
    public function getAccountHistory(Account $account, int $limit = 50): Collection
    {
        return $account->transactions()
            ->with('relatedAccount.user')
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get paginated transaction history for an account.
     */
    public function getAccountHistoryPaginated(Account $account, int $perPage = 10): LengthAwarePaginator
    {
        return $account->transactions()
            ->with('relatedAccount.user')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    /**
     * Get transactions by type.
     */
    public function getByType(string $type): Collection
    {
        return Transaction::where('type', $type)->get();
    }

    /**
     * Get transactions by status.
     */
    public function getByStatus(string $status): Collection
    {
        return Transaction::where('status', $status)->get();
    }

    /**
     * Get transactions for account by type.
     */
    public function getAccountTransactionsByType(Account $account, string $type): Collection
    {
        return Transaction::where('account_id', $account->id)
            ->where('type', $type)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get recent transactions for account.
     */
    public function getRecentForAccount(Account $account, int $limit = 10): Collection
    {
        return $account->transactions()
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get transactions between dates.
     */
    public function getBetweenDates(Account $account, \DateTime $startDate, \DateTime $endDate): Collection
    {
        return Transaction::where('account_id', $account->id)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get total transaction amount by type for account.
     */
    public function getTotalAmountByType(Account $account, string $type): float
    {
        return (float) Transaction::where('account_id', $account->id)
            ->where('type', $type)
            ->where('status', 'completed')
            ->sum('amount');
    }

    /**
     * Get transaction count for account.
     */
    public function getCountForAccount(Account $account): int
    {
        return Transaction::where('account_id', $account->id)->count();
    }

    /**
     * Get transactions with related account information.
     */
    public function getWithRelatedAccount(Account $account, int $limit = 50): Collection
    {
        return $account->transactions()
            ->with('relatedAccount.user')
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Create multiple transactions (for transfers).
     */
    public function createMultiple(array $transactionsData): Collection
    {
        $transactions = collect();
        
        foreach ($transactionsData as $data) {
            $transactions->push(Transaction::create($data));
        }
        
        return $transactions;
    }
}
