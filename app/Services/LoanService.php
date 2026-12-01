<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LoanService
{
    private const UNPAID_FINE_LIMIT_CENTS = 50000;
    private const MAX_ACTIVE_LOANS_PER_STUDENT = 2;
    public const DEFAULT_FINE_PER_DAY = 20;

    public function dashboardSummary(): array
    {
        $today = Carbon::today();
        $studentEmail = auth()->user()->email;
        $openLoans = Loan::query()
            ->whereNull('return_date')
            ->whereHas('student', fn ($student) => $student->where('student_email', $studentEmail));
        $issuedLoans = (clone $openLoans)->whereDate('issue_date', '<=', $today);

        return [
            'today' => $today->toDateString(),
            'stats' => [
                'books' => Book::query()->whereNull('archived_at')->count(),
                'activeLoans' => (clone $issuedLoans)->whereNull('archived_at')->count(),
                'overdueLoans' => (clone $issuedLoans)->whereNull('archived_at')->whereDate('due_date', '<', $today)->count(),
                'dueSoon' => (clone $issuedLoans)
                    ->whereNull('archived_at')
                    ->whereBetween('due_date', [$today, $today->copy()->addDays(3)])
                    ->count(),
            ],
            'recentLoans' => Loan::query()
                ->with([
                    'student:id,student_number,student_name',
                    'book:id,book_title',
                ])
                ->whereHas('student', fn ($student) => $student->where('student_email', $studentEmail))
                ->latest('issue_date')
                ->latest('id')
                ->whereNull('archived_at')
                ->limit(6)
                ->get(['id', 'student_id', 'book_id', 'issue_date', 'due_date', 'return_date']),
        ];
    }

    public function index(?string $search = null): LengthAwarePaginator
    {
        $search = $this->normalizeSearch($search);
        $studentEmail = auth()->user()->email;

        return Loan::query()
            ->select(['id', 'student_id', 'book_id', 'issue_date', 'due_date', 'return_date', 'fine_per_day'])
            ->whereNull('archived_at')
            ->whereHas('student', fn ($student) => $student->where('student_email', $studentEmail))
            ->with([
                'student:id,student_number,student_name',
                'book:id,book_isbn,book_title',
                'fine' => fn ($query) => $query->whereNull('archived_at')
                    ->select(['id', 'loan_id', 'calculated_fine', 'payment_status']),
            ])
            ->when($search !== null && $search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->whereHas('student', function ($student) use ($search): void {
                        $student->where('student_number', 'like', '%'.$search.'%')
                            ->orWhere('student_name', 'like', '%'.$search.'%');
                    })->orWhereHas('book', function ($book) use ($search): void {
                        $book->where('book_isbn', 'like', '%'.$search.'%')
                            ->orWhere('book_title', 'like', '%'.$search.'%');
                    })->orWhere('issue_date', 'like', '%'.$search.'%')
                        ->orWhere('due_date', 'like', '%'.$search.'%')
                        ->orWhere('return_date', 'like', '%'.$search.'%');
                });
            })
            ->orderByRaw('CASE WHEN issue_date = ? THEN 0 ELSE 1 END', [Carbon::today()->toDateString()])
            ->latest('issue_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();
    }

    public function formOptions(?Loan $loan = null): array
    {
        $studentEmail = auth()->user()->email;
        $openLoans = Loan::query()->whereNull('return_date');
        $activeBookCount = Book::query()->whereNull('archived_at')->count();
        $activeLoanCounts = (clone $openLoans)
            ->selectRaw('student_id, COUNT(*) as aggregate')
            ->groupBy('student_id')
            ->pluck('aggregate', 'student_id');
        $unavailableBookLoans = (clone $openLoans)
            ->when($loan && $loan->return_date === null, fn ($query) => $query->where('id', '!=', $loan->id))
            ->get(['book_id', 'issue_date'])
            ->keyBy('book_id');

        return [
            'today' => Carbon::today()->toDateString(),
            'defaultFinePerDay' => self::DEFAULT_FINE_PER_DAY,
            'bookEmptyMessage' => $activeBookCount === 0
                ? 'Add a book to the catalog before recording a loan.'
                : 'All books in the catalog are currently on loan.',
            'students' => Student::query()
                ->whereNull('archived_at')
                ->where('student_email', $studentEmail)
                ->orderBy('student_name')->get(['id', 'student_number', 'student_name'])
                ->map(fn (Student $student) => [
                    'id' => $student->id,
                    'student_number' => $student->student_number,
                    'student_name' => $student->student_name,
                    'active_loan_count' => (int) $activeLoanCounts->get($student->id, 0),
                    'disabled' => (int) $activeLoanCounts->get($student->id, 0) >= self::MAX_ACTIVE_LOANS_PER_STUDENT
                        && $student->id !== $loan?->student_id,
                ])
                ->sort(function (array $left, array $right): int {
                    $studentNumberOrder = strnatcasecmp($left['student_number'], $right['student_number']);

                    return $studentNumberOrder !== 0
                        ? $studentNumberOrder
                        : strnatcasecmp($left['student_name'], $right['student_name']);
                })
                ->values(),
            'books' => Book::query()
                ->whereNull('archived_at')
                ->orderBy('book_isbn')
                ->orderBy('id')
                ->get(['id', 'book_isbn', 'book_title'])
                ->map(function (Book $book) use ($unavailableBookLoans): array {
                    $openLoan = $unavailableBookLoans->get($book->id);
                    $unavailableReason = $openLoan === null
                        ? null
                        : (Carbon::parse($openLoan->issue_date)->greaterThan(Carbon::today()) ? 'Reserved' : 'Checked out');

                    return [
                        'id' => $book->id,
                        'book_isbn' => $book->book_isbn,
                        'book_title' => $book->book_title,
                        'disabled' => $unavailableReason !== null,
                        'unavailable_reason' => $unavailableReason,
                    ];
                }),
        ];
    }

    public function editFormData(Loan $loan): array
    {
        $loan->load([
            'fine' => fn ($query) => $query->whereNull('archived_at')
                ->select(['id', 'loan_id', 'calculated_fine', 'payment_status']),
        ]);

        return [
            'loan' => $loan,
            ...$this->formOptions($loan),
        ];
    }

    public function normalizeSearch(?string $search): ?string
    {
        $search = $search === null ? null : trim(strip_tags($search));

        return $search !== '' ? $search : null;
    }

    public function create(array $data): Loan
    {
        $data = $this->sanitize($data);
        $data['fine_per_day'] = self::DEFAULT_FINE_PER_DAY;

        return DB::transaction(function () use ($data): Loan {
            $studentId = (int) $data['student_id'];
            $willBeActive = empty($data['return_date'] ?? null);
            $this->assertStudentCanBorrow($studentId, null, $willBeActive);
            $bookId = (int) $data['book_id'];

            $this->assertBookAvailable($bookId);

            $loan = Loan::create($data);

            if ($loan->return_date !== null) {
                $this->synchronizeCalculatedFine($loan);
            }

            return $loan;
        });
    }

    public function show(Loan $loan): Loan
    {
        return $loan->load([
            'student:id,student_number,student_name',
            'book:id,publisher_id,book_isbn,book_title',
            'book.publisher:id,publisher_name',
            'fine' => fn ($query) => $query->whereNull('archived_at')
                ->select(['id', 'loan_id', 'calculated_fine', 'payment_status']),
        ]);
    }

    public function update(Loan $loan, array $data): bool
    {
        $data = $this->sanitize($data);
        $data['fine_per_day'] = self::DEFAULT_FINE_PER_DAY;
        $paymentStatus = $data['payment_status'] ?? null;
        unset($data['payment_status']);

        return DB::transaction(function () use ($loan, $data, $paymentStatus): bool {
            $loan = Loan::query()->lockForUpdate()->findOrFail($loan->getKey());
            $this->assertLoanBelongsToCurrentUser($loan);

            if ($paymentStatus !== null) {
                $loan->student()->lockForUpdate()->firstOrFail();
            }

            $studentId = (int) ($data['student_id'] ?? $loan->student_id);
            $bookId = (int) ($data['book_id'] ?? $loan->book_id);
            $returnDate = array_key_exists('return_date', $data) ? $data['return_date'] : $loan->return_date;

            $reopeningLoan = $loan->return_date !== null && empty($returnDate);
            $changingActiveBook = empty($returnDate) && $bookId !== (int) $loan->book_id;

            if ($studentId !== (int) $loan->student_id || $reopeningLoan || $changingActiveBook) {
                $this->assertStudentCanBorrow($studentId, $loan, empty($returnDate));
            }

            if (empty($returnDate)) {
                $this->assertBookAvailable($bookId, $loan);
            }

            $loan->update($data);
            $this->synchronizeCalculatedFine($loan);

            if ($paymentStatus !== null && $loan->return_date !== null) {
                $fine = $loan->fine()->whereNull('archived_at')->lockForUpdate()->first();

                if ($fine) {
                    $fine->update(['payment_status' => strtolower((string) $paymentStatus)]);
                }
            }

            return true;
        });
    }

    public function archive(Loan $loan): void
    {
        DB::transaction(function () use ($loan): void {
            $lockedLoan = Loan::query()->lockForUpdate()->findOrFail($loan->getKey());
            $this->assertLoanBelongsToCurrentUser($lockedLoan);

            if ($lockedLoan->return_date === null) {
                throw ValidationException::withMessages([
                    'loan' => 'A loan cannot be archived until the book has been returned.',
                ]);
            }

            $lockedLoan->forceFill(['archived_at' => now()])->save();
        });
    }

    public function restore(Loan $loan): void
    {
        DB::transaction(function () use ($loan): void {
            $lockedLoan = Loan::query()->lockForUpdate()->findOrFail($loan->getKey());
            $this->assertLoanBelongsToCurrentUser($lockedLoan);
            $lockedLoan->forceFill(['archived_at' => null])->save();
        });
    }

    private function assertStudentCanBorrow(int $studentId, ?Loan $except = null, bool $willBeActive = true): void
    {
        $student = Student::query()->whereKey($studentId)->lockForUpdate()->firstOrFail();

        abort_unless($student->student_email === auth()->user()->email, 403);

        if ($student->archived_at !== null) {
            throw ValidationException::withMessages([
                'student_id' => 'An archived student cannot receive a loan.',
            ]);
        }

        if ($willBeActive) {
            $activeLoanCount = Loan::query()
                ->where('student_id', $studentId)
                ->whereNull('return_date')
                ->when($except, fn ($query) => $query->where('id', '!=', $except->id))
                ->count();

            if ($activeLoanCount >= self::MAX_ACTIVE_LOANS_PER_STUDENT) {
                throw ValidationException::withMessages([
                    'student_id' => 'A student can have no more than 2 active loans at a time.',
                ]);
            }
        }

        $unpaidTotal = Fine::query()
            ->join('loans', 'loans.id', '=', 'fines.loan_id')
            ->where('fines.payment_status', 'unpaid')
            ->whereNull('fines.archived_at')
            ->where('loans.student_id', $studentId)
            ->sum('fines.calculated_fine');

        if ((int) round((float) $unpaidTotal * 100) > self::UNPAID_FINE_LIMIT_CENTS) {
            throw ValidationException::withMessages([
                'student_id' => 'This student cannot borrow while their unpaid fines exceed PHP 500.',
            ]);
        }

    }

    private function assertLoanBelongsToCurrentUser(Loan $loan): void
    {
        abort_unless($loan->student()->where('student_email', auth()->user()->email)->exists(), 403);
    }

    private function assertBookAvailable(int $bookId, ?Loan $except = null): void
    {
        $book = $this->lockBook($bookId);

        if ($book->archived_at !== null) {
            throw ValidationException::withMessages([
                'book_id' => 'An archived book cannot be loaned.',
            ]);
        }

        $hasOpenLoan = Loan::query()
            ->where('book_id', $bookId)
            ->whereNull('return_date')
            ->when($except, fn ($query) => $query->where('id', '!=', $except->id))
            ->exists();

        if ($hasOpenLoan) {
            throw ValidationException::withMessages([
                'book_id' => 'This book is reserved or already checked out.',
            ]);
        }
    }

    private function lockBook(int $bookId): Book
    {
        return Book::query()->whereKey($bookId)->lockForUpdate()->firstOrFail();
    }

    private function synchronizeCalculatedFine(Loan $loan): void
    {
        $fine = $loan->fine()->lockForUpdate()->first();

        if ($loan->return_date === null) {
            if ($fine && $fine->archived_at === null) {
                $fine->forceFill(['archived_at' => now()])->save();
            }

            return;
        }

        $dueDate = Carbon::parse($loan->due_date)->startOfDay();
        $returnDate = Carbon::parse($loan->return_date)->startOfDay();
        $overdueDays = max(0, (int) $dueDate->diffInDays($returnDate, false));
        $amount = round($overdueDays * (float) $loan->fine_per_day, 2);

        if ($amount <= 0) {
            if ($fine && $fine->archived_at === null) {
                $fine->forceFill(['archived_at' => now()])->save();
            }

            return;
        }

        if ($fine) {
            $updates = ['calculated_fine' => $amount, 'archived_at' => null];

            if ($fine->archived_at !== null) {
                $updates['payment_status'] = 'unpaid';
            }

            if ($fine->payment_status === 'paid' && (float) $fine->calculated_fine < $amount) {
                $updates['payment_status'] = 'unpaid';
            }

            $fine->forceFill($updates)->save();

            return;
        }

        $loan->fine()->create([
            'calculated_fine' => $amount,
            'payment_status' => 'unpaid',
        ]);
    }

    private function sanitize(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $data[$key] = trim(strip_tags($value));
            }
        }

        return $data;
    }
}
