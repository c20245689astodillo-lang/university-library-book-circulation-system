<?php

namespace App\Services;

use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class StudentService
{
    public function register(array $data): User
    {
        return DB::transaction(fn (): User => User::query()->create([
            'name' => trim(strip_tags((string) $data['name'])),
            'email' => Str::lower(trim((string) $data['email'])),
            'password' => Hash::make((string) $data['password']),
        ]));
    }

    public function updateProfile(User $user, array $data): bool
    {
        return DB::transaction(function () use ($user, $data): bool {
            $oldEmail = $user->email;
            $user->fill([
                'name' => trim(strip_tags((string) $data['name'])),
                'email' => Str::lower(trim((string) $data['email'])),
            ]);

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            if (! $user->save()) {
                return false;
            }

            Student::query()->where('student_email', $oldEmail)->update([
                'student_name' => $user->name,
                'student_email' => $user->email,
            ]);

            return true;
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

    public function syncAccount(User $user): Student
    {
        $email = Str::lower(trim($user->email));

        return DB::transaction(function () use ($user, $email): Student {
            $student = Student::query()->where('student_email', $email)->first();

            if ($student) {
                return $student;
            }

            User::query()->orderBy('id')->lockForUpdate()->firstOrFail();

            return Student::query()->firstOrCreate(
                ['student_email' => $email],
                [
                    'student_number' => $this->nextAvailableStudentNumber(),
                    'student_name' => trim(strip_tags($user->name)),
                ],
            );
        });
    }

    private function nextAvailableStudentNumber(): string
    {
        $lastNumber = 0;

        foreach (Student::query()->pluck('student_number') as $studentNumber) {
            if (preg_match('/^USR-(\d+)$/i', (string) $studentNumber, $matches) === 1) {
                $lastNumber = max($lastNumber, (int) $matches[1]);
            }
        }

        return 'USR-'.($lastNumber + 1);
    }
}
