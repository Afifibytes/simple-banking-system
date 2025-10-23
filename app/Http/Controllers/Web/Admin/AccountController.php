<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAccountRequest;
use App\Http\Requests\Admin\UpdateAccountStatusRequest;
use App\Models\Account;
use App\Services\AdminService;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function __construct(
        private readonly AdminService $adminService
    ) {}

    /**
     * Display a listing of all accounts.
     */
    public function index(Request $request)
    {
        $filters = $request->only(['search', 'status']);
        $accounts = $this->adminService->getPaginatedAccounts($filters, 15);
        $stats = $this->adminService->getAccountStatistics();

        return view('admin.accounts.index', compact('accounts', 'stats'));
    }

    /**
     * Show the form for creating a new account.
     */
    public function create()
    {
        $users = $this->adminService->getUsersWithoutAccounts();

        return view('admin.accounts.create', compact('users'));
    }

    /**
     * Store a newly created account.
     */
    public function store(StoreAccountRequest $request)
    {
        $result = $this->adminService->createAccountForUser($request->validated('user_id'));

        return redirect()->route('admin.accounts.index')
            ->with('success', "Account {$result['account']->account_number} created successfully for {$result['user']->name}.");
    }

    /**
     * Display the specified account with transaction history.
     */
    public function show(Account $account)
    {
        $data = $this->adminService->getAccountWithTransactions($account, 20);

        return view('admin.accounts.show', $data);
    }

    /**
     * Update the account status.
     */
    public function updateStatus(UpdateAccountStatusRequest $request, Account $account)
    {
        $oldStatus = $account->status;
        $newStatus = $request->validated('status');

        $this->adminService->updateAccountStatus($account, $newStatus);

        return redirect()->back()
            ->with('success', "Account status changed from {$oldStatus} to {$newStatus}.");
    }

    /**
     * Remove the specified account (soft delete by closing).
     */
    public function destroy(Account $account)
    {
        try {
            $accountNumber = $account->account_number;
            $userName = $account->user->name;

            $this->adminService->closeAccount($account);

            return redirect()->route('admin.accounts.index')
                ->with('success', "Account {$accountNumber} for {$userName} has been closed.");
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', $e->getMessage());
        }
    }
}
