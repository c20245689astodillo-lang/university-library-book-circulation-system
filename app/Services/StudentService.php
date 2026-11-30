<?php

namespace App\Services;

use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StudentService
{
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
