<?php

namespace App\Services;

use App\Models\Student;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class StudentService
{
    /*
    |--------------------------------------------------------------------------
    | REUSABLE SEARCH AND INPUT HELPERS
    |--------------------------------------------------------------------------
    */

    public function normalizeSearch(?string $search): ?string
    {
        $search = $search === null ? null : trim(strip_tags($search));

        return $search !== '' ? $search : null;
    }

    private function paginationLimit(int $perPage): int
    {
        return max(1, min($perPage, 100));
    }

    private function sanitize(array $data): array
    {
        foreach ($data as $key => $value) {
            if (! is_string($value)) {
                continue;
            }

            $value = trim(strip_tags($value));

            if ($key === 'student_number') {
                $value = strtoupper($value);
            } elseif ($key === 'student_email') {
                $value = mb_strtolower($value, 'UTF-8');
            }

            $data[$key] = $value;
        }

        return $data;
    }

    /*
    |--------------------------------------------------------------------------
    | STUDENT DIRECTORY
    |--------------------------------------------------------------------------
    */

    public function index(?string $search = null, int $perPage = 10): LengthAwarePaginator
    {
        $search = $this->normalizeSearch($search);

        return Student::query()
            ->select(['id', 'student_number', 'student_name', 'student_email'])
            ->whereNull('archived_at')
            ->whereNull('user_id')
            ->when($search !== null, function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('student_number', 'like', '%'.$search.'%')
                        ->orWhere('student_name', 'like', '%'.$search.'%')
                        ->orWhere('student_email', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('student_name')
            ->orderBy('student_number')
            ->paginate($this->paginationLimit($perPage))
            ->withQueryString();
    }

    /*
    |--------------------------------------------------------------------------
    | STUDENT CREATION AND UPDATES
    |--------------------------------------------------------------------------
    */

    public function create(array $data): Student
    {
        $data = $this->sanitize($data);

        return DB::transaction(fn (): Student => Student::query()->create($data));
    }

    public function update(Student $student, array $data): bool
    {
        $data = $this->sanitize($data);

        return DB::transaction(function () use ($student, $data): bool {
            $lockedStudent = Student::query()
                ->whereNull('archived_at')
                ->whereNull('user_id')
                ->lockForUpdate()
                ->findOrFail($student->getKey());

            return $lockedStudent->update($data);
        });
    }
}
