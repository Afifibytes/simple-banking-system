<?php

namespace App\Services;

use App\Exceptions\AccountClosureException;
use App\Interfaces\Repositories\AccountRepositoryInterface;
use App\Interfaces\Repositories\UserRepositoryInterface;
use App\Models\Account;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AdminService
{
    public function __construct(
        private AccountService             $accountService,
        private AccountRepositoryInterface $accountRepository,
        private UserRepositoryInterface    $userRepository
    ) {}

    /**
     * Get paginated accounts with search and filter capabilities.
     */
    public function getPaginatedAccounts(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->accountRepository->getPaginatedWithFilters($filters, $perPage);
    }

    /**
     * Get account statistics.
     */
    public function getAccountStatistics(): array
    {
        return $this->accountRepository->getStatistics();
    }

    /**
     * Create an account for a user (admin action).
     */
    public function createAccountForUser(int $userId): array
    {
        return DB::transaction(function () use ($userId) {
            $user = $this->userRepository->findOrFail($userId);
            $account = $this->accountService->createAccount($user);

            $this->logAdminAction('created_account', [
                'user_id' => $user->id,
                'account_number' => $account->account_number,
            ]);

            return [
                'account' => $account,
                'user' => $user,
            ];
        });
    }

    /**
     * Update account status (admin action).
     */
    public function updateAccountStatus(Account $account, string $newStatus): Account
    {
        return DB::transaction(function () use ($account, $newStatus) {
            $oldStatus = $account->status;
            $updatedAccount = $this->accountRepository->update($account, ['status' => $newStatus]);

            $this->logAdminAction('changed_account_status', [
                'account_id' => $updatedAccount->id,
                'account_number' => $updatedAccount->account_number,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
            ]);

            return $updatedAccount;
        });
    }

    /**
     * Close an account (admin action).
     */
    public function closeAccount(Account $account): Account
    {
        return DB::transaction(function () use ($account) {
            if ($account->balance > 0) {
                throw new AccountClosureException('Cannot close account with positive balance. Please transfer funds first.');
            }

            $updatedAccount = $this->accountRepository->update($account, ['status' => 'closed']);

            $this->logAdminAction('closed_account', [
                'account_id' => $updatedAccount->id,
                'account_number' => $updatedAccount->account_number,
                'user_name' => $updatedAccount->user->name,
            ]);

            return $updatedAccount;
        });
    }

    /**
     * Get users without accounts.
     */
    public function getUsersWithoutAccounts()
    {
        return $this->userRepository->getUsersWithoutAccounts();
    }

    /**
     * Get account details with transaction history.
     */
    public function getAccountWithTransactions(Account $account, int $perPage = 20): array
    {
        $accountWithData = $this->accountRepository->findWithTransactions($account->id, $perPage);
        $transactions = $account->transactions()->paginate($perPage);

        return [
            'account' => $accountWithData,
            'transactions' => $transactions,
        ];
    }

    /**
     * Log admin actions for audit trail.
     */
    private function logAdminAction(string $action, array $data = []): void
    {
        $logData = array_merge([
            'admin_id' => auth()->id(),
            'admin_email' => auth()->user()->email,
            'action' => $action,
        ], $data);

        Log::info("Admin action: {$action}", $logData);
    }
}
