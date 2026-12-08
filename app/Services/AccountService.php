<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AccountService
{
    /*
    |--------------------------------------------------------------------------
    | REUSABLE SANITIZATION
    |--------------------------------------------------------------------------
    */

    private function sanitizeName(string $name): string
    {
        return trim(strip_tags($name));
    }

    private function normalizeEmail(string $email): string
    {
        return Str::lower(trim($email));
    }

    /*
    |--------------------------------------------------------------------------
    | ACCOUNT REGISTRATION
    |--------------------------------------------------------------------------
    */

    public function register(array $data): User
    {
        return DB::transaction(fn (): User => User::query()->create([
            'name' => $this->sanitizeName((string) $data['name']),
            'email' => $this->normalizeEmail((string) $data['email']),
            'password' => Hash::make((string) $data['password']),
            'is_librarian' => true,
        ]));
    }

    /*
    |--------------------------------------------------------------------------
    | PROFILE MANAGEMENT
    |--------------------------------------------------------------------------
    */

    public function updateProfile(User $user, array $data): bool
    {
        return DB::transaction(function () use ($user, $data): bool {
            $user->fill([
                'name' => $this->sanitizeName((string) $data['name']),
                'email' => $this->normalizeEmail((string) $data['email']),
            ]);

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            return $user->save();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | PASSWORD MANAGEMENT
    |--------------------------------------------------------------------------
    */

    public function updatePassword(User $user, string $password): bool
    {
        return DB::transaction(fn (): bool => $user->forceFill(['password' => Hash::make($password)])->save());
    }

    public function resetPassword(User $user, string $password): bool
    {
        return DB::transaction(fn (): bool => $user->forceFill([
            'password' => Hash::make($password),
            'remember_token' => Str::random(60),
        ])->save());
    }

    /*
    |--------------------------------------------------------------------------
    | EMAIL VERIFICATION
    |--------------------------------------------------------------------------
    */

    public function verifyEmail(User $user): bool
    {
        return DB::transaction(fn (): bool => $user->markEmailAsVerified());
    }
}
