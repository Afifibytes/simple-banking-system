<?php

namespace App\Services;

use App\Exceptions\DepositFailedException;
use App\Exceptions\InsufficientFundsException;
use App\Exceptions\InvalidAccountException;
use App\Exceptions\TransferFailedException;
use App\Interfaces\Repositories\AccountRepositoryInterface;
use App\Interfaces\Repositories\TransactionRepositoryInterface;
use App\Models\Account;
use App\Models\Transaction;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class TransactionService
{
    public function __construct(
        private AccountService                 $accountService,
        private TransactionRepositoryInterface $transactionRepository,
        private AccountRepositoryInterface     $accountRepository
    ) {}

    /**
     * Deposit money into an account.
     *
     * @throws DepositFailedException
     * @throws InvalidAccountException
     * @throws InvalidArgumentException
     */
    public function deposit(Account $account, float $amount, ?string $description = null): Transaction
    {
        try {
            $this->validateDepositInput($amount, $account);

            return $this->executeDepositTransaction($account, $amount, $description);
        } catch (InvalidAccountException|InvalidArgumentException $e) {
            throw $e;
        } catch (Exception $e) {
            throw new DepositFailedException(
                'Deposit operation failed: ' . $e->getMessage(),
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Validate deposit input parameters.
     *
     * @throws InvalidArgumentException
     * @throws InvalidAccountException
     */
    private function validateDepositInput(float $amount, Account $account): void
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Deposit amount must be greater than zero.');
        }

        if (!$account->isActive()) {
            throw new InvalidAccountException('Account is not active.');
        }
    }

    /**
     * Execute the deposit transaction within a database transaction.
     */
    private function executeDepositTransaction(Account $account, float $amount, ?string $description): Transaction
    {
        return DB::transaction(function () use ($account, $amount, $description) {
            $lockedAccount = $this->accountService->lockAccount($account->id);

            $balanceBefore = $lockedAccount->balance;
            $balanceAfter = $balanceBefore + $amount;

            $transaction = $this->createDepositTransaction($lockedAccount, $amount, $balanceBefore, $balanceAfter, $description);

            $this->updateAccountAfterDeposit($lockedAccount, $balanceAfter);

            return $transaction;
        });
    }

    /**
     * Create a deposit transaction record.
     */
    private function createDepositTransaction(Account $lockedAccount, float $amount, float $balanceBefore, float $balanceAfter, ?string $description): Transaction
    {
        return $this->transactionRepository->create([
            'transaction_id' => (string) Str::uuid(),
            'account_id' => $lockedAccount->id,
            'type' => 'deposit',
            'amount' => $amount,
            'balance_before' => $balanceBefore,
            'balance_after' => $balanceAfter,
            'description' => $description ?? 'Deposit',
            'status' => 'completed',
        ]);
    }

    /**
     * Update account balance after deposit.
     */
    private function updateAccountAfterDeposit(Account $lockedAccount, float $balanceAfter): void
    {
        $this->accountRepository->updateBalance($lockedAccount, $balanceAfter);
    }

    /**
     * Transfer money from one account to another.
     *
     * @throws TransferFailedException
     * @throws InvalidAccountException
     * @throws InvalidArgumentException
     * @throws InsufficientFundsException
     */
    public function transfer(
        Account $fromAccount,
        Account $toAccount,
        float $amount,
        ?string $description = null
    ): array {
        try {
            $this->validateTransferInput($amount, $fromAccount, $toAccount);

            return $this->executeTransferTransaction($fromAccount, $toAccount, $amount, $description);
        } catch (InsufficientFundsException|InvalidAccountException|InvalidArgumentException $e) {
            throw $e;
        } catch (Exception $e) {
            throw new TransferFailedException(
                'Transfer operation failed: ' . $e->getMessage(),
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Validate transfer input parameters.
     *
     * @throws InvalidArgumentException
     * @throws InvalidAccountException
     */
    private function validateTransferInput(float $amount, Account $fromAccount, Account $toAccount): void
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Transfer amount must be greater than zero.');
        }

        if (!$fromAccount->isActive()) {
            throw new InvalidAccountException('Source account is not active.');
        }

        if (!$toAccount->isActive()) {
            throw new InvalidAccountException('Destination account is not active.');
        }

        if ($fromAccount->id === $toAccount->id) {
            throw new InvalidArgumentException('Cannot transfer to the same account.');
        }
    }

    /**
     * Execute the transfer transaction within a database transaction.
     */
    private function executeTransferTransaction(Account $fromAccount, Account $toAccount, float $amount, ?string $description): array
    {
        return DB::transaction(function () use ($fromAccount, $toAccount, $amount, $description) {
            $lockedAccounts = $this->lockAccountsForTransfer($fromAccount, $toAccount);
            $lockedFromAccount = $lockedAccounts[$fromAccount->id];
            $lockedToAccount = $lockedAccounts[$toAccount->id];

            $this->validateSufficientFunds($lockedFromAccount, $amount);

            return $this->processTransferTransactions($lockedFromAccount, $lockedToAccount, $amount, $description);
        });
    }

    /**
     * Lock both accounts in a consistent order to prevent deadlocks.
     */
    private function lockAccountsForTransfer(Account $fromAccount, Account $toAccount): \Illuminate\Database\Eloquent\Collection
    {
        $accounts = [$fromAccount->id, $toAccount->id];
        return $this->accountRepository->lockMultipleForUpdate($accounts);
    }

    /**
     * Validate that the source account has sufficient funds.
     *
     * @throws InsufficientFundsException
     */
    private function validateSufficientFunds(Account $lockedFromAccount, float $amount): void
    {
        if (!$lockedFromAccount->hasSufficientBalance($amount)) {
            throw new InsufficientFundsException(
                'Insufficient funds. Available balance: ' . $lockedFromAccount->balance
            );
        }
    }

    /**
     * Process both debit and credit transactions for a transfer.
     */
    private function processTransferTransactions(Account $lockedFromAccount, Account $lockedToAccount, float $amount, ?string $description): array
    {
        $transferId = (string) Str::uuid();

        $debitTransaction = $this->createDebitTransaction($lockedFromAccount, $lockedToAccount, $amount, $transferId, $description);
        $this->accountRepository->updateBalance($lockedFromAccount, $debitTransaction->balance_after);

        $creditTransaction = $this->createCreditTransaction($lockedToAccount, $lockedFromAccount, $amount, $transferId, $description);
        $this->accountRepository->updateBalance($lockedToAccount, $creditTransaction->balance_after);

        return [
            'debit_transaction' => $debitTransaction,
            'credit_transaction' => $creditTransaction,
        ];
    }

    /**
     * Create a debit transaction for the source account.
     */
    private function createDebitTransaction(Account $lockedFromAccount, Account $lockedToAccount, float $amount, string $transferId, ?string $description): Transaction
    {
        $fromBalanceBefore = $lockedFromAccount->balance;
        $fromBalanceAfter = $fromBalanceBefore - $amount;

        return $this->transactionRepository->create([
            'transaction_id' => $transferId,
            'account_id' => $lockedFromAccount->id,
            'type' => 'transfer_out',
            'amount' => $amount,
            'balance_before' => $fromBalanceBefore,
            'balance_after' => $fromBalanceAfter,
            'related_account_id' => $lockedToAccount->id,
            'description' => $description ?? 'Transfer to ' . $lockedToAccount->account_number,
            'status' => 'completed',
        ]);
    }

    /**
     * Create a credit transaction for the destination account.
     */
    private function createCreditTransaction(Account $lockedToAccount, Account $lockedFromAccount, float $amount, string $transferId, ?string $description): Transaction
    {
        $toBalanceBefore = $lockedToAccount->balance;
        $toBalanceAfter = $toBalanceBefore + $amount;

        return $this->transactionRepository->create([
            'transaction_id' => (string) Str::uuid(),
            'account_id' => $lockedToAccount->id,
            'type' => 'transfer_in',
            'amount' => $amount,
            'balance_before' => $toBalanceBefore,
            'balance_after' => $toBalanceAfter,
            'related_account_id' => $lockedFromAccount->id,
            'related_transaction_id' => $transferId,
            'description' => $description ?? 'Transfer from ' . $lockedFromAccount->account_number,
            'status' => 'completed',
        ]);
    }

    /**
     * Get transaction history for an account.
     */
    public function getTransactionHistory(Account $account, int $limit = 50): \Illuminate\Database\Eloquent\Collection
    {
        return $this->transactionRepository->getAccountHistory($account, $limit);
    }

    /**
     * Get paginated transaction history for an account.
     */
    public function getPaginatedTransactionHistory(Account $account, int $perPage = 10): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return $this->transactionRepository->getAccountHistoryPaginated($account, $perPage);
    }

    /**
     * Format deposit success message.
     */
    public function formatDepositSuccessMessage(Transaction $transaction): string
    {
        return 'Deposit of $' . number_format($transaction->amount, 2) . ' completed successfully!';
    }

    /**
     * Format transfer success message.
     */
    public function formatTransferSuccessMessage(array $result): string
    {
        return 'Transfer of $' . number_format($result['debit_transaction']->amount, 2) . ' completed successfully!';
    }
}

