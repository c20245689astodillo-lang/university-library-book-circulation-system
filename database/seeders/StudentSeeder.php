<?php

namespace Database\Seeders;

use App\Models\Student;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    /*
    |--------------------------------------------------------------------------
    | SAMPLE STUDENTS
    |--------------------------------------------------------------------------
    */

    public function run(): void
    {
        $students = [
            ['2024-001', 'Alyssa Mendoza', 'alyssa.mendoza@student.university.edu'],
            ['2024-002', 'Brent Santos', 'brent.santos@student.university.edu'],
            ['2024-003', 'Camille Reyes', 'camille.reyes@student.university.edu'],
            ['2024-004', 'Daniel Flores', 'daniel.flores@student.university.edu'],
            ['2024-005', 'Elaine Cruz', 'elaine.cruz@student.university.edu'],
            ['2024-006', 'Gabriel Ramos', 'gabriel.ramos@student.university.edu'],
            ['2024-007', 'Hannah Castillo', 'hannah.castillo@student.university.edu'],
            ['2024-008', 'Ivan Garcia', 'ivan.garcia@student.university.edu'],
        ];

        foreach ($students as [$number, $name, $email]) {
            Student::query()->firstOrCreate(
                ['student_number' => $number],
                [
                    'student_name' => $name,
                    'student_email' => mb_strtolower($email, 'UTF-8'),
                ],
            );
        }
    }
}
