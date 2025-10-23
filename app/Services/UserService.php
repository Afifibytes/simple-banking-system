<?php

namespace App\Services;

use App\Interfaces\Repositories\UserRepositoryInterface;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function __construct(
        private UserRepositoryInterface $userRepository
    ) {}

    /**
     * Create a new user account.
     */
    public function createUser(array $data): User
    {
        /** @var User $user */
        $user = $this->userRepository->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        event(new Registered($user));

        return $user;
    }

    /**
     * Update user profile information.
     */
    public function updateProfile(User $user, array $data): User
    {
        return $this->userRepository->update($user, $data);
    }

    /**
     * Delete a user account.
     */
    public function deleteUser(User $user): bool
    {
        return DB::transaction(function () use ($user) {
            Auth::logout();

            $deleted = $this->userRepository->delete($user);

            request()->session()->invalidate();
            request()->session()->regenerateToken();

            return $deleted;
        });
    }

    /**
     * Authenticate and login a user.
     */
    public function loginUser(User $user): void
    {
        Auth::login($user);
    }
}
