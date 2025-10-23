<?php

namespace App\Interfaces\Repositories;

use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TransactionRepositoryInterface extends EloquentRepositoryInterface
{
    /**
     * Find a transaction by transaction ID.
     */
    public function findByTransactionId(string $transactionId): ?Transaction;

    /**
     * Get transaction history for an account.
     */
    public function getAccountHistory(Account $account, int $limit = 50): Collection;

    /**
     * Get paginated transaction history for an account.
     */
    public function getAccountHistoryPaginated(Account $account, int $perPage = 10): LengthAwarePaginator;

    /**
     * Get transactions by type.
     */
    public function getByType(string $type): Collection;

    /**
     * Get transactions by status.
     */
    public function getByStatus(string $status): Collection;

    /**
     * Get transactions for account by type.
     */
    public function getAccountTransactionsByType(Account $account, string $type): Collection;

    /**
     * Get recent transactions for account.
     */
    public function getRecentForAccount(Account $account, int $limit = 10): Collection;

    /**
     * Get transactions between dates.
     */
    public function getBetweenDates(Account $account, \DateTime $startDate, \DateTime $endDate): Collection;

    /**
     * Get total transaction amount by type for account.
     */
    public function getTotalAmountByType(Account $account, string $type): float;

    /**
     * Get transaction count for account.
     */
    public function getCountForAccount(Account $account): int;



    /**
     * Get transactions with related account information.
     */
    public function getWithRelatedAccount(Account $account, int $limit = 50): Collection;

    /**
     * Create multiple transactions (for transfers).
     */
    public function createMultiple(array $transactionsData): Collection;
}
