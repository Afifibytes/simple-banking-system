<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\DepositRequest;
use App\Services\AccountService;
use App\Services\TransactionService;
use Exception;
use Illuminate\Http\Request;
use InvalidArgumentException;

class DepositController extends Controller
{
    public function __construct(
        private readonly TransactionService $transactionService,
        private readonly AccountService $accountService
    ) {}

    /**
     * Show the deposit form.
     */
    public function create(Request $request)
    {
        try {
            $account = $this->accountService->getUserAccount($request->user());

            return view('deposit.create', ['account' => $account]);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('account.create')
                ->with('warning', 'Please create an account first.');
        }
    }

    /**
     * Process the deposit.
     */
    public function store(DepositRequest $request)
    {
        try {
            $account = $this->accountService->getUserAccount($request->user());

            $transaction = $this->transactionService->deposit(
                $account,
                $request->validated('amount'),
                $request->validated('description')
            );

            $successMessage = $this->transactionService->formatDepositSuccessMessage($transaction);

            return redirect()->route('dashboard')
                ->with('success', $successMessage);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('account.create')
                ->with('error', 'Please create an account first.');
        } catch (Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Deposit failed: ' . $e->getMessage());
        }
    }
}

