<?php

use App\Http\Controllers\Web\AccountController;
use App\Http\Controllers\Web\Admin\AccountController as AdminAccountController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\DepositController;
use App\Http\Controllers\Web\ProfileController;
use App\Http\Controllers\Web\TransferController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/account/create', [AccountController::class, 'create'])->name('account.create');
    Route::post('/account', [AccountController::class, 'store'])->name('account.store');

    Route::get('/deposit', [DepositController::class, 'create'])->name('deposit.create');
    Route::post('/deposit', [DepositController::class, 'store'])->name('deposit.store');

    Route::get('/transfer', [TransferController::class, 'create'])->name('transfer.create');
    Route::post('/transfer', [TransferController::class, 'store'])->name('transfer.store');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/accounts', [AdminAccountController::class, 'index'])->name('accounts.index');
    Route::get('/accounts/create', [AdminAccountController::class, 'create'])->name('accounts.create');
    Route::post('/accounts', [AdminAccountController::class, 'store'])->name('accounts.store');
    Route::get('/accounts/{account}', [AdminAccountController::class, 'show'])->name('accounts.show');
    Route::patch('/accounts/{account}/status', [AdminAccountController::class, 'updateStatus'])->name('accounts.updateStatus');
    Route::delete('/accounts/{account}', [AdminAccountController::class, 'destroy'])->name('accounts.destroy');
});

require __DIR__.'/auth.php';
