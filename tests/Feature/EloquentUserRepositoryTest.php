<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\User;
use App\Repositories\EloquentUserRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EloquentUserRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private EloquentUserRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new EloquentUserRepository();
    }

    /**
     * Test create method.
     */
    public function test_create(): void
    {
        $userData = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => bcrypt('password123')
        ];

        $user = $this->repository->create($userData);

        $this->assertInstanceOf(User::class, $user);
        $this->assertDatabaseHas('users', [
            'name' => 'John Doe',
            'email' => 'john@example.com'
        ]);
    }

    /**
     * Test findOrFail method.
     */
    public function test_find_or_fail(): void
    {
        $user = User::factory()->create([
            'name' => 'Jane Doe',
            'email' => 'jane@example.com'
        ]);

        $foundUser = $this->repository->findOrFail($user->id);

        $this->assertInstanceOf(User::class, $foundUser);
        $this->assertEquals($user->id, $foundUser->id);
        $this->assertEquals('Jane Doe', $foundUser->name);
        $this->assertEquals('jane@example.com', $foundUser->email);
    }

    /**
     * Test findOrFail throws exception for non-existent user.
     */
    public function test_find_or_fail_throws_exception(): void
    {
        $this->expectException(ModelNotFoundException::class);
        $this->repository->findOrFail(999);
    }

    /**
     * Test update method.
     */
    public function test_update(): void
    {
        $user = User::factory()->create([
            'name' => 'Original Name',
            'email' => 'original@example.com'
        ]);

        $updateData = [
            'name' => 'Updated Name',
            'email' => 'updated@example.com'
        ];

        $updatedUser = $this->repository->update($user, $updateData);

        $this->assertInstanceOf(User::class, $updatedUser);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
            'email' => 'updated@example.com'
        ]);
    }

    /**
     * Test delete method.
     */
    public function test_delete(): void
    {
        $user = User::factory()->create([
            'name' => 'User To Delete',
            'email' => 'delete@example.com'
        ]);

        $result = $this->repository->delete($user);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('users', [
            'id' => $user->id,
            'email' => 'delete@example.com'
        ]);
    }

    /**
     * Test getUsersWithoutAccounts method.
     */
    public function test_get_users_without_accounts(): void
    {
        $userWithAccount = User::factory()->create(['name' => 'User With Account']);
        $userWithoutAccount1 = User::factory()->create(['name' => 'User Without Account 1']);
        $userWithoutAccount2 = User::factory()->create(['name' => 'User Without Account 2']);

        Account::factory()->create(['user_id' => $userWithAccount->id]);

        $usersWithoutAccounts = $this->repository->getUsersWithoutAccounts();

        $this->assertCount(2, $usersWithoutAccounts);
        $this->assertTrue($usersWithoutAccounts->contains('id', $userWithoutAccount1->id));
        $this->assertTrue($usersWithoutAccounts->contains('id', $userWithoutAccount2->id));
        $this->assertFalse($usersWithoutAccounts->contains('id', $userWithAccount->id));
    }

    /**
     * Test findByEmail method.
     */
    public function test_find_by_email(): void
    {
        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com'
        ]);

        $foundUser = $this->repository->findByEmail('test@example.com');

        $this->assertInstanceOf(User::class, $foundUser);
        $this->assertEquals($user->id, $foundUser->id);
        $this->assertEquals('test@example.com', $foundUser->email);
    }

    /**
     * Test findByEmail returns null for non-existent email.
     */
    public function test_find_by_email_returns_null(): void
    {
        $foundUser = $this->repository->findByEmail('nonexistent@example.com');

        $this->assertNull($foundUser);
    }

    /**
     * Test that soft deleted users are excluded from getUsersWithoutAccounts.
     */
    public function test_get_users_without_accounts_excludes_soft_deleted(): void
    {
        $activeUser = User::factory()->create(['name' => 'Active User']);
        $deletedUser = User::factory()->create(['name' => 'Deleted User']);

        $deletedUser->delete();

        $usersWithoutAccounts = $this->repository->getUsersWithoutAccounts();

        $this->assertCount(1, $usersWithoutAccounts);
        $this->assertTrue($usersWithoutAccounts->contains('id', $activeUser->id));
        $this->assertFalse($usersWithoutAccounts->contains('id', $deletedUser->id));
    }
}
