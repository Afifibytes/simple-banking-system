<?php

namespace App\Services;

use App\Interfaces\Repositories\AccountRepositoryInterface;
use App\Models\Account;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AccountService
{
    public function __construct(
        private AccountRepositoryInterface $accountRepository
    ) {}

    /**
     * Generate a unique account number.
     */
    public function generateAccountNumber(): string
    {
        do {
            $accountNumber = '1' . str_pad(mt_rand(0, 999999999), 9, '0', STR_PAD_LEFT);
        } while ($this->accountRepository->accountNumberExists($accountNumber));

        return $accountNumber;
    }

    /**
     * Create a new account for a user.
     */
    public function createAccount(User $user): Account
    {
        return DB::transaction(function () use ($user) {
            return $this->accountRepository->create([
                'user_id' => $user->id,
                'account_number' => $this->generateAccountNumber(),
                'balance' => 0.00,
                'status' => 'active',
            ]);
        });
    }

    /**
     * Get account by account number.
     */
    public function getAccountByNumber(string $accountNumber): ?Account
    {
        return $this->accountRepository->findActiveByAccountNumber($accountNumber);
    }

    /**
     * Get account balance.
     */
    public function getBalance(Account $account): float
    {
        return (float) $this->accountRepository->fresh($account)->balance;
    }

    /**
     * Lock account for update (prevents race conditions).
     */
    public function lockAccount(int $accountId): Account
    {
        return $this->accountRepository->lockForUpdate($accountId);
    }

    /**
     * Check if user has an active account.
     */
    public function userHasAccount(User $user): bool
    {
        return $user->account !== null;
    }

    /**
     * Get user's account or throw exception if not found.
     */
    public function getUserAccount(User $user): Account
    {
        if (!$this->userHasAccount($user)) {
            throw new InvalidArgumentException('User does not have an account.');
        }

        return $user->account;
    }

    /**
     * Validate and get destination account for transfers.
     */
    public function validateDestinationAccount(string $accountNumber): Account
    {
        $account = $this->getAccountByNumber($accountNumber);

        if (!$account) {
            throw new InvalidArgumentException('Destination account not found or inactive.');
        }

        return $account;
    }
}

