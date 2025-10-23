<?php

namespace Tests\Unit;

use App\Interfaces\Repositories\AccountRepositoryInterface;
use App\Interfaces\Repositories\UserRepositoryInterface;
use App\Models\Account;
use App\Models\User;
use App\Services\AccountService;
use App\Services\AdminService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\CreatesApplication;

class AdminServiceTest extends BaseTestCase
{
    use CreatesApplication;

    private AdminService $adminService;
    private $accountServiceMock;
    private $accountRepositoryMock;
    private $userRepositoryMock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->accountServiceMock = Mockery::mock(AccountService::class);
        $this->accountRepositoryMock = Mockery::mock(AccountRepositoryInterface::class);
        $this->userRepositoryMock = Mockery::mock(UserRepositoryInterface::class);

        $this->app->instance(AccountService::class, $this->accountServiceMock);
        $this->app->instance(AccountRepositoryInterface::class, $this->accountRepositoryMock);
        $this->app->instance(UserRepositoryInterface::class, $this->userRepositoryMock);

        $this->adminService = new AdminService(
            $this->accountServiceMock,
            $this->accountRepositoryMock,
            $this->userRepositoryMock
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /**
     * Test getPaginatedAccounts method.
     */
    public function test_get_paginated_accounts(): void
    {
        $filters = ['status' => 'active'];
        $perPage = 15;
        $expectedResult = new LengthAwarePaginator([], 0, $perPage);

        $this->accountRepositoryMock
            ->shouldReceive('getPaginatedWithFilters')
            ->once()
            ->with($filters, $perPage)
            ->andReturn($expectedResult);

        $result = $this->adminService->getPaginatedAccounts($filters, $perPage);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertEquals($expectedResult, $result);
    }

    /**
     * Test createAccountForUser method.
     */
    public function test_create_account_for_user(): void
    {
        $userId = 1;
        $user = new User([
            'id' => 1,
            'name' => 'Test User',
            'email' => 'test@example.com'
        ]);

        $account = new Account([
            'id' => 1,
            'user_id' => 1,
            'account_number' => '1234567890',
            'balance' => 0.00,
            'status' => 'active'
        ]);

        $this->userRepositoryMock
            ->shouldReceive('findOrFail')
            ->once()
            ->with($userId)
            ->andReturn($user);

        $this->accountServiceMock
            ->shouldReceive('createAccount')
            ->once()
            ->with($user)
            ->andReturn($account);

        Auth::shouldReceive('id')->andReturn(1);
        Auth::shouldReceive('user')->andReturn((object)['email' => 'admin@example.com']);

        Log::shouldReceive('info')
            ->once()
            ->with(Mockery::type('string'), Mockery::type('array'));

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(function ($callback) {
                return $callback();
            });

        $result = $this->adminService->createAccountForUser($userId);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('account', $result);
        $this->assertArrayHasKey('user', $result);
        $this->assertEquals($account, $result['account']);
        $this->assertEquals($user, $result['user']);
    }

    /**
     * Test updateAccountStatus method.
     */
    public function test_update_account_status(): void
    {
        $newStatus = 'inactive';

        $account = new Account([
            'id' => 1,
            'account_number' => '1234567890',
            'status' => 'active'
        ]);

        $updatedAccount = new Account([
            'id' => 1,
            'account_number' => '1234567890',
            'status' => 'inactive'
        ]);

        $this->accountRepositoryMock
            ->shouldReceive('update')
            ->once()
            ->with($account, ['status' => $newStatus])
            ->andReturn($updatedAccount);

        Auth::shouldReceive('id')->andReturn(1);
        Auth::shouldReceive('user')->andReturn((object)['email' => 'admin@example.com']);

        Log::shouldReceive('info')
            ->once()
            ->with(Mockery::type('string'), Mockery::type('array'));

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(function ($callback) {
                return $callback();
            });

        $result = $this->adminService->updateAccountStatus($account, $newStatus);

        $this->assertInstanceOf(Account::class, $result);
        $this->assertEquals($updatedAccount, $result);
    }

    /**
     * Test closeAccount method.
     */
    public function test_close_account(): void
    {
        $user = new User([
            'id' => 1,
            'name' => 'Test User',
            'email' => 'test@example.com'
        ]);

        $account = new Account([
            'id' => 1,
            'account_number' => '1234567890',
            'balance' => 0.00,
            'status' => 'active'
        ]);
        $account->setRelation('user', $user);

        $closedAccount = new Account([
            'id' => 1,
            'account_number' => '1234567890',
            'balance' => 0.00,
            'status' => 'closed'
        ]);
        $closedAccount->setRelation('user', $user);

        $this->accountRepositoryMock
            ->shouldReceive('update')
            ->once()
            ->with($account, ['status' => 'closed'])
            ->andReturn($closedAccount);

        Auth::shouldReceive('id')->andReturn(1);
        Auth::shouldReceive('user')->andReturn((object)['email' => 'admin@example.com']);

        Log::shouldReceive('info')
            ->once()
            ->with(Mockery::type('string'), Mockery::type('array'));

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(function ($callback) {
                return $callback();
            });

        $result = $this->adminService->closeAccount($account);

        $this->assertInstanceOf(Account::class, $result);
        $this->assertEquals($closedAccount, $result);
    }

    /**
     * Test closeAccount fails with non-zero balance.
     */
    public function test_close_account_fails_with_balance(): void
    {
        $account = new Account([
            'id' => 1,
            'account_number' => '1234567890',
            'balance' => 100.00,
            'status' => 'active'
        ]);

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(function ($callback) {
                return $callback();
            });

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Cannot close account with positive balance. Please transfer funds first.');

        $this->adminService->closeAccount($account);
    }
}
