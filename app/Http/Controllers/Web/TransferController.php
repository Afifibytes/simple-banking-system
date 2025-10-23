<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\InsufficientFundsException;
use App\Exceptions\InvalidAccountException;
use App\Http\Controllers\Controller;
use App\Http\Requests\TransferRequest;
use App\Services\AccountService;
use App\Services\TransactionService;
use Exception;
use Illuminate\Http\Request;
use InvalidArgumentException;

class TransferController extends Controller
{
    public function __construct(
        private readonly TransactionService $transactionService,
        private readonly AccountService $accountService
    ) {}

    /**
     * Show the transfer form.
     */
    public function create(Request $request)
    {
        try {
            $account = $this->accountService->getUserAccount($request->user());
            return view('transfer.create', ['account' => $account]);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('account.create')
                ->with('warning', 'Please create an account first.');
        }
    }

    /**
     * Process the transfer.
     */
    public function store(TransferRequest $request)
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

            $successMessage = $this->transactionService->formatTransferSuccessMessage($result);

            return redirect()->route('dashboard')
                ->with('success', $successMessage);
        } catch (InvalidArgumentException $e) {
            if (str_contains($e->getMessage(), 'does not have an account')) {
                return redirect()->route('account.create')
                    ->with('error', 'Please create an account first.');
            }

            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        } catch (InsufficientFundsException|InvalidAccountException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        } catch (Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Transfer failed: ' . $e->getMessage());
        }
    }
}

