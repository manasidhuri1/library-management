<?php

namespace App\Repositories\Auth;

use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;


class RegisterUserRepository
{
    public function create(array $data): User
    {
        return User::create($data);
    }

    // public function findByEmail(string $email): ?User
    // {
    //     return User::where('email', $email)->first();
    // }

    // public function emailExists(string $email): bool
    // {
    //     return User::where('email', $email)->exists();
    // }

    // public function findById(int $id): ?User
    // {
    //     return User::find($id);
    // }

    // public function findByIdOrFail(int $id): User
    // {
    //     return User::findOrFail($id);
    // }


}
