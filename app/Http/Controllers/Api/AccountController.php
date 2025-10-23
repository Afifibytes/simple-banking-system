<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AccountResource;
use App\Services\AccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class AccountController extends Controller
{
    public function __construct(
        private readonly AccountService $accountService
    ) {}

    /**
     * Get the authenticated user's account.
     */
    public function show(Request $request): AccountResource|JsonResponse
    {
        try {
            $account = $this->accountService->getUserAccount($request->user());

            return new AccountResource($account);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => 'No account found for this user.',
            ], 404);
        }
    }

    /**
     * Create a new account for the authenticated user.
     */
    public function store(Request $request): AccountResource|JsonResponse
    {
        $user = $request->user();

        if ($this->accountService->userHasAccount($user)) {
            return response()->json([
                'message' => 'User already has an account.',
            ], 400);
        }

        $account = $this->accountService->createAccount($user);

        return new AccountResource($account);
    }

    /**
     * Get account balance.
     */
    public function balance(Request $request): JsonResponse
    {
        try {
            $account = $this->accountService->getUserAccount($request->user());

            return response()->json([
                'account_number' => $account->account_number,
                'balance' => (float) $account->balance,
                'currency' => 'USD',
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => 'No account found for this user.',
            ], 404);
        }
    }
}

