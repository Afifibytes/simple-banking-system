<?php

namespace App\Interfaces\Repositories;

use App\Models\Account;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface AccountRepositoryInterface extends EloquentRepositoryInterface
{
    /**
     * Find an account by account number.
     */
    public function findByAccountNumber(string $accountNumber): ?Account;

    /**
     * Find an active account by account number.
     */
    public function findActiveByAccountNumber(string $accountNumber): ?Account;

    /**
     * Update account balance.
     */
    public function updateBalance(Account $account, float $newBalance): Account;

    /**
     * Lock account for update (prevents race conditions).
     */
    public function lockForUpdate(int $accountId): Account;

    /**
     * Lock multiple accounts for update in consistent order.
     */
    public function lockMultipleForUpdate(array $accountIds): Collection;

    /**
     * Check if account number exists.
     */
    public function accountNumberExists(string $accountNumber): bool;

    /**
     * Get account with user relationship.
     */
    public function findWithUser(int $id): ?Account;

    /**
     * Get account with transactions.
     */
    public function findWithTransactions(int $id, int $transactionLimit = 20): ?Account;

    /**
     * Get paginated accounts with filters.
     */
    public function getPaginatedWithFilters(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * Get account statistics.
     */
    public function getStatistics(): array;

    /**
     * Get accounts by status.
     */
    public function getByStatus(string $status): Collection;

    /**
     * Count accounts by status.
     */
    public function countByStatus(string $status): int;

    /**
     * Get total balance for active accounts.
     */
    public function getTotalActiveBalance(): float;
}
