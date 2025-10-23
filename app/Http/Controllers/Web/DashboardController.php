<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\AccountService;
use App\Services\TransactionService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class DashboardController extends Controller
{
    public function __construct(
        private TransactionService $transactionService,
        private AccountService $accountService
    ) {}

    /**
     * Display the dashboard.
     */
    public function index(Request $request)
    {
        try {
            $account = $this->accountService->getUserAccount($request->user());
            $transactions = $this->transactionService->getPaginatedTransactionHistory($account, 10);

            return view('dashboard', [
                'account' => $account,
                'transactions' => $transactions,
            ]);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('account.create')
                ->with('warning', 'Please create an account to continue.');
        }
    }
}

