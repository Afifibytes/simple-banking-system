<?php

namespace App\Repositories;

use App\Interfaces\Repositories\UserRepositoryInterface;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class EloquentUserRepository extends EloquentRepository implements UserRepositoryInterface
{
    /**
     * Get the model class name.
     */
    protected function model(): string
    {
        return User::class;
    }

    /**
     * Find a user by email.
     */
    public function findByEmail(string $email): ?User
    {
        return $this->findFirstBy('email', $email);
    }

    /**
     * Update a user.
     */
    public function update(Model $user, array $data): Model
    {
        $user->fill($data);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return $user->fresh();
    }

    /**
     * Get users without accounts.
     */
    public function getUsersWithoutAccounts(): Collection
    {
        return User::whereDoesntHave('account')->get();
    }

    /**
     * Check if email exists.
     */
    public function emailExists(string $email): bool
    {
        return $this->existsBy('email', $email);
    }
}
