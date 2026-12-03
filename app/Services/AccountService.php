<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AccountService
{
    public function register(array $data): User
    {
        return DB::transaction(fn (): User => User::query()->create([
            'name' => trim(strip_tags((string) $data['name'])),
            'email' => Str::lower(trim((string) $data['email'])),
            'password' => Hash::make((string) $data['password']),
            'is_librarian' => true,
        ]));
    }

    public function updateProfile(User $user, array $data): bool
    {
        return DB::transaction(function () use ($user, $data): bool {
            $user->fill([
                'name' => trim(strip_tags((string) $data['name'])),
                'email' => Str::lower(trim((string) $data['email'])),
            ]);

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            return $user->save();
        });
    }

    public function updatePassword(User $user, string $password): bool
    {
        return $user->forceFill(['password' => Hash::make($password)])->save();
    }

    public function resetPassword(User $user, string $password): bool
    {
        return $user->forceFill([
            'password' => Hash::make($password),
            'remember_token' => Str::random(60),
        ])->save();
    }

    public function verifyEmail(User $user): bool
    {
        return $user->markEmailAsVerified();
    }
}
