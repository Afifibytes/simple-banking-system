<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\AccountService;
use App\Services\TransactionService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $accountService = app(AccountService::class);
        $transactionService = app(TransactionService::class);

        $user1 = User::create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => bcrypt('password'),
        ]);

        $user2 = User::create([
            'name' => 'Jane Smith',
            'email' => 'jane@example.com',
            'password' => bcrypt('password'),
        ]);

        $user3 = User::create([
            'name' => 'Bob Johnson',
            'email' => 'bob@example.com',
            'password' => bcrypt('password'),
        ]);

        $account1 = $accountService->createAccount($user1);
        $account2 = $accountService->createAccount($user2);
        $account3 = $accountService->createAccount($user3);

        $transactionService->deposit($account1, 1000.00, 'Initial deposit');
        $transactionService->deposit($account2, 500.00, 'Initial deposit');
        $transactionService->deposit($account3, 750.00, 'Initial deposit');

        $transactionService->transfer($account1, $account2, 100.00, 'Payment for services');
        $transactionService->transfer($account2, $account3, 50.00, 'Gift');

        $this->command->info('Database seeded successfully!');
        $this->command->info('Demo accounts created:');
        $this->command->info("John Doe: {$account1->account_number} (Balance: \${$account1->fresh()->balance})");
        $this->command->info("Jane Smith: {$account2->account_number} (Balance: \${$account2->fresh()->balance})");
        $this->command->info("Bob Johnson: {$account3->account_number} (Balance: \${$account3->fresh()->balance})");
        $this->command->info('All users have password: password');
    }
}

