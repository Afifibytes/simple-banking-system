<?php

namespace App\Interfaces\Repositories;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface UserRepositoryInterface extends EloquentRepositoryInterface
{
    /**
     * Find a user by email.
     */
    public function findByEmail(string $email): ?User;

    /**
     * Get users without accounts.
     */
    public function getUsersWithoutAccounts(): Collection;

    /**
     * Check if email exists.
     */
    public function emailExists(string $email): bool;
}
