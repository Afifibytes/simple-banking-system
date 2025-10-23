<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAccountRequest;
use App\Services\AccountService;

class AccountController extends Controller
{
    public function __construct(
        private AccountService $accountService
    ) {}

    /**
     * Show the form for creating a new account.
     */
    public function create()
    {
        return view('account.create');
    }

    /**
     * Store a newly created account.
     */
    public function store(StoreAccountRequest $request)
    {
        $user = $request->user();
        $account = $this->accountService->createAccount($user);

        return redirect()->route('dashboard')
            ->with('success', 'Account created successfully! Your account number is: ' . $account->account_number);
    }
}

