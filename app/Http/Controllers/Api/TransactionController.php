<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\InsufficientFundsException;
use App\Exceptions\InvalidAccountException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\DepositRequest;
use App\Http\Requests\Api\TransferRequest;
use App\Http\Resources\TransactionResource;
use App\Services\AccountService;
use App\Services\TransactionService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class TransactionController extends Controller
{
    public function __construct(
        private readonly TransactionService $transactionService,
        private readonly AccountService $accountService
    ) {}

    /**
     * Get transaction history.
     */
    public function index(Request $request)
    {
        try {
            $account = $this->accountService->getUserAccount($request->user());
            $limit = $request->query('limit', 50);
            $transactions = $this->transactionService->getTransactionHistory($account, $limit);

            return TransactionResource::collection($transactions);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => 'No account found for this user.',
            ], 404);
        }
    }

    /**
     * Make a deposit.
     */
    public function deposit(DepositRequest $request)
    {
        try {
            $account = $this->accountService->getUserAccount($request->user());

            $transaction = $this->transactionService->deposit(
                $account,
                $request->validated('amount'),
                $request->validated('description')
            );

            return (new TransactionResource($transaction))->response()->setStatusCode(201);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => 'No account found for this user.',
            ], 404);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Deposit failed.',
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Make a transfer.
     */
    public function transfer(TransferRequest $request): JsonResponse
    {
        try {
            $fromAccount = $this->accountService->getUserAccount($request->user());
            $toAccount = $this->accountService->validateDestinationAccount(
                $request->validated('to_account_number')
            );

            $result = $this->transactionService->transfer(
                $fromAccount,
                $toAccount,
                $request->validated('amount'),
                $request->validated('description')
            );

            return response()->json([
                'message' => 'Transfer completed successfully.',
                'debit_transaction' => new TransactionResource($result['debit_transaction']),
                'credit_transaction' => new TransactionResource($result['credit_transaction']),
            ], 201);
        } catch (InvalidArgumentException $e) {
            if (str_contains($e->getMessage(), 'does not have an account')) {
                return response()->json([
                    'message' => 'No account found for this user.',
                ], 404);
            }

            return response()->json([
                'message' => 'Transfer failed.',
                'error' => $e->getMessage(),
            ], 404);
        } catch (InsufficientFundsException|InvalidAccountException $e) {
            return response()->json([
                'message' => 'Transfer failed.',
                'error' => $e->getMessage(),
            ], 400);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Transfer failed.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}

