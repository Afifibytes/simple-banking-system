<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\User;
use App\Repositories\EloquentAccountRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EloquentAccountRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private EloquentAccountRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new EloquentAccountRepository();
    }

    /**
     * Test create method.
     */
    public function test_create(): void
    {
        $user = User::factory()->create();
        $accountData = [
            'user_id' => $user->id,
            'account_number' => '1234567890',
            'balance' => 100.00,
            'status' => 'active'
        ];

        $account = $this->repository->create($accountData);

        $this->assertInstanceOf(Account::class, $account);
        $this->assertDatabaseHas('accounts', [
            'user_id' => $user->id,
            'account_number' => '1234567890',
            'balance' => 100.00,
            'status' => 'active'
        ]);
    }

    /**
     * Test findByAccountNumber method.
     */
    public function test_find_by_account_number(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create([
            'user_id' => $user->id,
            'account_number' => '1234567890',
            'status' => 'active'
        ]);

        $foundAccount = $this->repository->findByAccountNumber('1234567890');

        $this->assertInstanceOf(Account::class, $foundAccount);
        $this->assertEquals($account->id, $foundAccount->id);
        $this->assertEquals('1234567890', $foundAccount->account_number);
    }

    /**
     * Test findActiveByAccountNumber method.
     */
    public function test_find_active_by_account_number(): void
    {
        $user = User::factory()->create();
        $activeAccount = Account::factory()->create([
            'user_id' => $user->id,
            'account_number' => '1111111111',
            'status' => 'active'
        ]);

        $foundActiveAccount = $this->repository->findActiveByAccountNumber('1111111111');
        $foundInactiveAccount = $this->repository->findActiveByAccountNumber('2222222222');

        $this->assertInstanceOf(Account::class, $foundActiveAccount);
        $this->assertEquals($activeAccount->id, $foundActiveAccount->id);
        $this->assertNull($foundInactiveAccount);
    }

    /**
     * Test accountNumberExists method.
     */
    public function test_account_number_exists(): void
    {
        $user = User::factory()->create();
        Account::factory()->create([
            'user_id' => $user->id,
            'account_number' => '1234567890'
        ]);

        $this->assertTrue($this->repository->accountNumberExists('1234567890'));
        $this->assertFalse($this->repository->accountNumberExists('9999999999'));
    }

    /**
     * Test updateBalance method.
     */
    public function test_update_balance(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create([
            'user_id' => $user->id,
            'balance' => 100.00
        ]);

        $this->repository->updateBalance($account, 250.00);

        $this->assertDatabaseHas('accounts', [
            'id' => $account->id,
            'balance' => 250.00
        ]);
    }

    /**
     * Test lockForUpdate method.
     */
    public function test_lock_for_update(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create([
            'user_id' => $user->id,
            'balance' => 100.00
        ]);

        $lockedAccount = $this->repository->lockForUpdate($account->id);

        $this->assertInstanceOf(Account::class, $lockedAccount);
        $this->assertEquals($account->id, $lockedAccount->id);
        $this->assertEquals(100.00, $lockedAccount->balance);
    }

    /**
     * Test lockMultipleForUpdate method.
     */
    public function test_lock_multiple_for_update(): void
    {
        $user = User::factory()->create();
        $account1 = Account::factory()->create([
            'user_id' => $user->id,
            'balance' => 100.00
        ]);
        $account2 = Account::factory()->create([
            'user_id' => $user->id,
            'balance' => 200.00
        ]);

        $lockedAccounts = $this->repository->lockMultipleForUpdate([$account1->id, $account2->id]);

        $this->assertInstanceOf(Collection::class, $lockedAccounts);
        $this->assertCount(2, $lockedAccounts);
        $this->assertTrue($lockedAccounts->has($account1->id));
        $this->assertTrue($lockedAccounts->has($account2->id));
        $this->assertEquals(100.00, $lockedAccounts[$account1->id]->balance);
        $this->assertEquals(200.00, $lockedAccounts[$account2->id]->balance);
    }

    /**
     * Test update method.
     */
    public function test_update(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create([
            'user_id' => $user->id,
            'status' => 'active'
        ]);

        $updatedAccount = $this->repository->update($account, ['status' => 'suspended']);

        $this->assertInstanceOf(Account::class, $updatedAccount);
        $this->assertDatabaseHas('accounts', [
            'id' => $account->id,
            'status' => 'suspended'
        ]);
    }

    /**
     * Test fresh method.
     */
    public function test_fresh(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create([
            'user_id' => $user->id,
            'balance' => 100.00
        ]);

        \DB::table('accounts')->where('id', $account->id)->update(['balance' => 300.00]);

        $freshAccount = $this->repository->fresh($account);

        $this->assertInstanceOf(Account::class, $freshAccount);
        $this->assertEquals(300.00, $freshAccount->balance);
        $this->assertEquals(100.00, $account->balance); // Original should be unchanged
    }
}
