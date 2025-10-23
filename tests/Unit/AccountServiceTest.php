<?php

namespace Tests\Unit;

use App\Interfaces\Repositories\AccountRepositoryInterface;
use App\Models\Account;
use App\Models\User;
use App\Services\AccountService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\CreatesApplication;

class AccountServiceTest extends BaseTestCase
{
    use CreatesApplication;

    private AccountService $accountService;
    private $accountRepositoryMock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->accountRepositoryMock = Mockery::mock(AccountRepositoryInterface::class);

        $this->app->instance(AccountRepositoryInterface::class, $this->accountRepositoryMock);

        $this->accountService = new AccountService($this->accountRepositoryMock);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /**
     * Test generateAccountNumber creates unique account number.
     */
    public function test_generate_account_number_creates_unique_number(): void
    {
        $this->accountRepositoryMock
            ->shouldReceive('accountNumberExists')
            ->twice()
            ->andReturn(true, false);

        $accountNumber = $this->accountService->generateAccountNumber();

        $this->assertIsString($accountNumber);
        $this->assertEquals(10, strlen($accountNumber));
        $this->assertStringStartsWith('1', $accountNumber);
        $this->assertMatchesRegularExpression('/^1\d{9}$/', $accountNumber);
    }

    /**
     * Test createAccount successfully creates account.
     */
    public function test_create_account_success(): void
    {
        $user = new User([
            'id' => 1,
            'name' => 'Test User',
            'email' => 'test@example.com'
        ]);

        $expectedAccount = new Account([
            'id' => 1,
            'user_id' => 1,
            'account_number' => '1234567890',
            'balance' => 0.00,
            'status' => 'active'
        ]);

        $this->accountRepositoryMock
            ->shouldReceive('accountNumberExists')
            ->once()
            ->andReturn(false);

        $this->accountRepositoryMock
            ->shouldReceive('create')
            ->once()
            ->with(Mockery::on(function ($data) use ($user) {
                return $data['user_id'] === $user->id
                    && isset($data['account_number'])
                    && $data['balance'] === 0.00
                    && $data['status'] === 'active';
            }))
            ->andReturn($expectedAccount);

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(function ($callback) {
                return $callback();
            });

        $result = $this->accountService->createAccount($user);

        $this->assertInstanceOf(Account::class, $result);
        $this->assertEquals($expectedAccount, $result);
    }

    /**
     * Test lockAccount method.
     */
    public function test_lock_account(): void
    {
        $accountId = 1;
        $expectedAccount = new Account([
            'id' => 1,
            'account_number' => '1234567890',
            'balance' => 100.00,
            'status' => 'active'
        ]);

        $this->accountRepositoryMock
            ->shouldReceive('lockForUpdate')
            ->once()
            ->with($accountId)
            ->andReturn($expectedAccount);

        $result = $this->accountService->lockAccount($accountId);

        $this->assertInstanceOf(Account::class, $result);
        $this->assertEquals($expectedAccount, $result);
    }

    /**
     * Test getAccountByNumber method.
     */
    public function test_get_account_by_number(): void
    {
        $accountNumber = '1234567890';
        $expectedAccount = new Account([
            'id' => 1,
            'account_number' => $accountNumber,
            'balance' => 100.00,
            'status' => 'active'
        ]);

        $this->accountRepositoryMock
            ->shouldReceive('findActiveByAccountNumber')
            ->once()
            ->with($accountNumber)
            ->andReturn($expectedAccount);

        $result = $this->accountService->getAccountByNumber($accountNumber);

        $this->assertInstanceOf(Account::class, $result);
        $this->assertEquals($expectedAccount, $result);
    }

    /**
     * Test getBalance method.
     */
    public function test_get_balance(): void
    {
        $account = new Account([
            'id' => 1,
            'account_number' => '1234567890',
            'balance' => 100.00,
            'status' => 'active'
        ]);

        $freshAccount = new Account([
            'id' => 1,
            'account_number' => '1234567890',
            'balance' => 150.00,
            'status' => 'active'
        ]);

        $this->accountRepositoryMock
            ->shouldReceive('fresh')
            ->once()
            ->with($account)
            ->andReturn($freshAccount);

        $result = $this->accountService->getBalance($account);

        $this->assertEquals(150.00, $result);
    }

    /**
     * Test userHasAccount method when user has account.
     */
    public function test_user_has_account_returns_true(): void
    {
        $account = new Account([
            'id' => 1,
            'account_number' => '1234567890',
            'balance' => 100.00,
            'status' => 'active'
        ]);

        $user = new User([
            'id' => 1,
            'name' => 'Test User',
            'email' => 'test@example.com'
        ]);
        $user->setRelation('account', $account);

        $result = $this->accountService->userHasAccount($user);

        $this->assertTrue($result);
    }

    /**
     * Test userHasAccount method when user has no account.
     */
    public function test_user_has_account_returns_false(): void
    {
        $user = new User([
            'id' => 1,
            'name' => 'Test User',
            'email' => 'test@example.com'
        ]);
        $user->setRelation('account', null);

        $result = $this->accountService->userHasAccount($user);

        $this->assertFalse($result);
    }

    /**
     * Test getUserAccount method when user has account.
     */
    public function test_get_user_account_success(): void
    {
        $account = new Account([
            'id' => 1,
            'account_number' => '1234567890',
            'balance' => 100.00,
            'status' => 'active'
        ]);

        $user = new User([
            'id' => 1,
            'name' => 'Test User',
            'email' => 'test@example.com'
        ]);
        $user->setRelation('account', $account);

        $result = $this->accountService->getUserAccount($user);

        $this->assertInstanceOf(Account::class, $result);
        $this->assertEquals($account, $result);
    }

    /**
     * Test getUserAccount method when user has no account.
     */
    public function test_get_user_account_throws_exception(): void
    {
        $user = new User([
            'id' => 1,
            'name' => 'Test User',
            'email' => 'test@example.com'
        ]);
        $user->setRelation('account', null);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('User does not have an account.');

        $this->accountService->getUserAccount($user);
    }

    /**
     * Test validateDestinationAccount method when account exists.
     */
    public function test_validate_destination_account_success(): void
    {
        $accountNumber = '1234567890';
        $account = new Account([
            'id' => 1,
            'account_number' => $accountNumber,
            'balance' => 100.00,
            'status' => 'active'
        ]);

        $this->accountRepositoryMock
            ->shouldReceive('findActiveByAccountNumber')
            ->once()
            ->with($accountNumber)
            ->andReturn($account);

        $result = $this->accountService->validateDestinationAccount($accountNumber);

        $this->assertInstanceOf(Account::class, $result);
        $this->assertEquals($account, $result);
    }

    /**
     * Test validateDestinationAccount method when account does not exist.
     */
    public function test_validate_destination_account_throws_exception(): void
    {
        $accountNumber = '1234567890';

        $this->accountRepositoryMock
            ->shouldReceive('findActiveByAccountNumber')
            ->once()
            ->with($accountNumber)
            ->andReturn(null);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Destination account not found or inactive.');

        $this->accountService->validateDestinationAccount($accountNumber);
    }
}
