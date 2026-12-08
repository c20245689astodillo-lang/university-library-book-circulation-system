<?php

namespace App\Services;

use App\Models\Student;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentService
{
    private const STUDENT_NUMBER_YEAR = 2024;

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

        return $this->directoryQuery($search, false)
            ->paginate($this->paginationLimit($perPage))
            ->withQueryString();
    }

    public function archived(?string $search = null, int $perPage = 10): LengthAwarePaginator
    {
        $search = $this->normalizeSearch($search);

        return $this->directoryQuery($search, true)
            ->paginate($this->paginationLimit($perPage))
            ->withQueryString();
    }

    /*
    |--------------------------------------------------------------------------
    | STUDENT CREATION AND UPDATES
    |--------------------------------------------------------------------------
    */

    public function createFormData(): array
    {
        return ['nextStudentNumber' => $this->nextStudentNumber(self::STUDENT_NUMBER_YEAR)];
    }

    public function create(array $data): Student
    {
        $data = $this->sanitize($data);
        $requestedStudentNumber = $data['student_number'] ?? null;
        $year = self::STUDENT_NUMBER_YEAR;

        return DB::transaction(function () use ($data, $requestedStudentNumber, $year): Student {
            $this->lockStudentNumberSequence();
            $nextStudentNumber = $this->nextStudentNumber($year);

            if ($requestedStudentNumber !== $nextStudentNumber) {
                throw ValidationException::withMessages([
                    'student_number' => "The next student number is {$nextStudentNumber}. Refresh this page before saving.",
                ]);
            }

            $data['student_number'] = $nextStudentNumber;

            return Student::query()->create($data);
        });
    }

    public function update(Student $student, array $data): bool
    {
        $data = $this->sanitize($data);
        unset($data['student_number']);

        return DB::transaction(function () use ($student, $data): bool {
            $lockedStudent = Student::query()
                ->whereNull('archived_at')
                ->whereNull('user_id')
                ->lockForUpdate()
                ->findOrFail($student->getKey());

            return $lockedStudent->update($data);
        });
    }

    public function archive(Student $student): void
    {
        DB::transaction(function () use ($student): void {
            $lockedStudent = Student::query()
                ->whereNull('archived_at')
                ->whereNull('user_id')
                ->lockForUpdate()
                ->findOrFail($student->getKey());

            if ($lockedStudent->loans()->active()->exists()) {
                throw ValidationException::withMessages([
                    'student' => 'A student with an active checkout or reservation cannot be archived.',
                ]);
            }

            $lockedStudent->forceFill(['archived_at' => now()])->save();
        });
    }

    public function restore(Student $student): void
    {
        DB::transaction(function () use ($student): void {
            $lockedStudent = Student::query()
                ->whereNotNull('archived_at')
                ->whereNull('user_id')
                ->lockForUpdate()
                ->findOrFail($student->getKey());

            $lockedStudent->forceFill(['archived_at' => null])->save();
        });
    }

    private function directoryQuery(?string $search, bool $archived): Builder
    {
        return Student::query()
            ->select(['id', 'student_number', 'student_name', 'student_email', 'archived_at'])
            ->withCount(['loans as active_loans_count' => fn ($query) => $query->active()])
            ->whereNull('user_id')
            ->when(
                $archived,
                fn (Builder $query) => $query->whereNotNull('archived_at'),
                fn (Builder $query) => $query->whereNull('archived_at'),
            )
            ->when($search !== null, function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('student_number', 'like', '%'.$search.'%')
                        ->orWhere('student_name', 'like', '%'.$search.'%')
                        ->orWhere('student_email', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('student_name')
            ->orderBy('student_number');
    }

    private function lockStudentNumberSequence(): void
    {
        // Lock a shared row before reading the sequence so parallel adds cannot pick the same number.
        User::query()->orderBy('id')->lockForUpdate()->firstOrFail();
    }

    private function nextStudentNumber(int $year): string
    {
        $yearPrefix = sprintf('%04d-', $year);
        $lastSequence = 0;

        foreach (Student::query()->where('student_number', 'like', $yearPrefix.'%')->pluck('student_number') as $studentNumber) {
            if (preg_match('/^'.preg_quote($yearPrefix, '/').'([0-9]{3})$/', $studentNumber, $matches) === 1) {
                $lastSequence = max($lastSequence, (int) $matches[1]);
            }
        }

        if ($lastSequence >= 999) {
            throw ValidationException::withMessages([
                'student_number' => "All student numbers for {$year} are in use. Contact the system administrator to extend the number format.",
            ]);
        }

        return $yearPrefix.sprintf('%03d', $lastSequence + 1);
    }
}
