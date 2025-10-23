<?php

namespace App\Repositories;

use App\Interfaces\Repositories\AccountRepositoryInterface;
use App\Models\Account;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentAccountRepository extends EloquentRepository implements AccountRepositoryInterface
{
    /**
     * Get the model class name.
     */
    protected function model(): string
    {
        return Account::class;
    }

    /**
     * Find an account by account number.
     */
    public function findByAccountNumber(string $accountNumber): ?Account
    {
        return Account::where('account_number', $accountNumber)->first();
    }

    /**
     * Find an active account by account number.
     */
    public function findActiveByAccountNumber(string $accountNumber): ?Account
    {
        return Account::where('account_number', $accountNumber)
            ->where('status', 'active')
            ->first();
    }

    /**
     * Update account balance.
     */
    public function updateBalance(Account $account, float $newBalance): Account
    {
        $account->update(['balance' => $newBalance]);
        return $account;
    }

    /**
     * Lock account for update (prevents race conditions).
     */
    public function lockForUpdate(int $accountId): Account
    {
        return Account::where('id', $accountId)->lockForUpdate()->firstOrFail();
    }

    /**
     * Lock multiple accounts for update in consistent order.
     */
    public function lockMultipleForUpdate(array $accountIds): Collection
    {
        sort($accountIds);
        
        return Account::whereIn('id', $accountIds)
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
    }

    /**
     * Check if account number exists.
     */
    public function accountNumberExists(string $accountNumber): bool
    {
        return Account::where('account_number', $accountNumber)->exists();
    }

    /**
     * Get account with user relationship.
     */
    public function findWithUser(int $id): ?Account
    {
        return Account::with('user')->find($id);
    }

    /**
     * Get account with transactions.
     */
    public function findWithTransactions(int $id, int $transactionLimit = 20): ?Account
    {
        return Account::with(['user', 'transactions' => function ($query) use ($transactionLimit) {
            $query->orderBy('created_at', 'desc')->limit($transactionLimit);
        }])->find($id);
    }

    /**
     * Get paginated accounts with filters.
     */
    public function getPaginatedWithFilters(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Account::with('user');

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $q) use ($search) {
                $q->where('account_number', 'like', "%{$search}%")
                  ->orWhereHas('user', function (Builder $userQuery) use ($search) {
                      $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    /**
     * Get account statistics.
     */
    public function getStatistics(): array
    {
        return [
            'total_accounts' => Account::count(),
            'active_accounts' => Account::where('status', 'active')->count(),
            'suspended_accounts' => Account::where('status', 'suspended')->count(),
            'closed_accounts' => Account::where('status', 'closed')->count(),
            'total_balance' => Account::where('status', 'active')->sum('balance'),
        ];
    }

    /**
     * Get accounts by status.
     */
    public function getByStatus(string $status): Collection
    {
        return Account::where('status', $status)->get();
    }

    /**
     * Count accounts by status.
     */
    public function countByStatus(string $status): int
    {
        return Account::where('status', $status)->count();
    }

    /**
     * Get total balance for active accounts.
     */
    public function getTotalActiveBalance(): float
    {
        return (float) Account::where('status', 'active')->sum('balance');
    }
}
