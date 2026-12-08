<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LoanService
{
    /*
    |--------------------------------------------------------------------------
    | CIRCULATION RULES
    |--------------------------------------------------------------------------
    */

    private const UNPAID_FINE_LIMIT_CENTS = 50000;

    private const MAX_ACTIVE_ITEMS_PER_STUDENT = 2;

    public const DEFAULT_FINE_PER_DAY = 20;

    public const RESERVATION_PICKUP_DAYS = 3;

    /*
    |--------------------------------------------------------------------------
    | REUSABLE SANITIZATION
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
            if (is_string($value)) {
                $data[$key] = trim(strip_tags($value));
            }
        }

        return $data;
    }

    /*
    |--------------------------------------------------------------------------
    | DASHBOARD SUMMARY
    |--------------------------------------------------------------------------
    */

    public function dashboardSummary(): array
    {
        $this->refreshOverdueFines();

        $today = Carbon::today();
        $issuedLoans = $this->checkedOutLoansQuery();
        $activeFines = Fine::query()
            ->whereNull('archived_at')
            ->whereHas('loan', function ($query) use ($today): void {
                $query->whereNull('archived_at')
                    ->where(function ($query) use ($today): void {
                        $query->whereNotNull('return_date')
                            ->orWhere(function ($query) use ($today): void {
                                $query->whereNull('return_date')
                                    ->whereNull('reserved_at')
                                    ->where('issue_date', '<=', $today->toDateString())
                                    ->where('due_date', '<', $today->toDateString());
                            });
                    });
            });

        return [
            'today' => $today->toDateString(),
            'stats' => [
                'books' => Book::query()->whereNull('archived_at')->count(),
                'activeLoans' => (clone $issuedLoans)->count(),
                'overdueLoans' => (clone $issuedLoans)->where('due_date', '<', $today->toDateString())->count(),
                'dueSoon' => (clone $issuedLoans)
                    ->whereBetween('due_date', [$today->toDateString(), $today->copy()->addDays(3)->toDateString()])
                    ->count(),
                'unpaidFineCount' => (clone $activeFines)->where('payment_status', 'unpaid')->count(),
            ],
            'recentLoans' => Loan::query()
                ->with([
                    'student:id,student_number,student_name',
                    'book:id,book_title',
                ])
                ->latest('issue_date')
                ->latest('id')
                ->whereNull('archived_at')
                ->limit(6)
                ->get(['id', 'student_id', 'book_id', 'issue_date', 'due_date', 'return_date']),
            'recentFines' => (clone $activeFines)
                ->with([
                    'loan:id,student_id,book_id,return_date',
                    'loan.student:id,student_number,student_name',
                    'loan.book:id,book_title',
                ])
                ->select(['id', 'loan_id', 'calculated_fine', 'payment_status'])
                ->orderByRaw("CASE WHEN payment_status = 'unpaid' THEN 0 ELSE 1 END")
                ->latest('id')
                ->limit(8)
                ->get(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | LOAN LIST AND FORM DATA
    |--------------------------------------------------------------------------
    */

    public function index(?string $search = null, int $perPage = 10): LengthAwarePaginator
    {
        $this->refreshOverdueFines();
        $search = $this->normalizeSearch($search);

        return Loan::query()
            ->select(['id', 'student_id', 'book_id', 'issue_date', 'reserved_at', 'due_date', 'return_date', 'created_at', 'fine_per_day'])
            ->whereNull('archived_at')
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
            ->paginate($this->paginationLimit($perPage))
            ->through(fn (Loan $loan) => $this->presentReservationState($loan))
            ->withQueryString();
    }

    public function formOptions(?Loan $loan = null): array
    {
        $this->refreshMissedPickups();
        $openLoans = $this->activeLoansQuery();
        $activeBookCount = Book::query()->whereNull('archived_at')->count();
        $activeItemCounts = $this->activeLoansQuery()
            ->selectRaw('student_id, COUNT(*) as aggregate')
            ->groupBy('student_id')
            ->pluck('aggregate', 'student_id');
        $missedPickupCounts = Loan::withTrashed()
            ->selectRaw('student_id, COUNT(*) as aggregate')
            ->whereNotNull('missed_pickup_at')
            ->groupBy('student_id')
            ->pluck('aggregate', 'student_id');
        $unavailableBookLoans = (clone $openLoans)
            ->when($loan && $loan->return_date === null, fn ($query) => $query->where('id', '!=', $loan->id))
            ->get(['book_id', 'issue_date', 'reserved_at', 'created_at'])
            ->keyBy('book_id');

        return [
            'today' => Carbon::today()->toDateString(),
            'defaultFinePerDay' => self::DEFAULT_FINE_PER_DAY,
            'bookEmptyMessage' => $activeBookCount === 0
                ? 'Add a book to the catalog before recording a loan.'
                : 'All books in the catalog are currently on loan.',
            'students' => Student::query()
                ->whereNull('archived_at')
                ->where(function ($query) use ($loan): void {
                    $query->whereNull('user_id');

                    if ($loan !== null) {
                        $query->orWhere('id', $loan->student_id);
                    }
                })
                ->orderBy('student_name')->get(['id', 'student_number', 'student_name'])
                ->map(fn (Student $student) => [
                    'id' => $student->id,
                    'student_number' => $student->student_number,
                    'student_name' => $student->student_name,
                    'active_item_count' => (int) $activeItemCounts->get($student->id, 0),
                    'missed_pickup_count' => (int) $missedPickupCounts->get($student->id, 0),
                    'disabled' => (int) $activeItemCounts->get($student->id, 0) >= self::MAX_ACTIVE_ITEMS_PER_STUDENT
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
                ->orderByRaw("CASE WHEN book_isbn LIKE '100-%' THEN 0 ELSE 1 END")
                ->orderByRaw("CASE WHEN book_isbn LIKE '100-%' THEN CAST(SUBSTR(book_isbn, 5) AS DECIMAL(10, 0)) END")
                ->orderBy('book_isbn')
                ->orderBy('id')
                ->get(['id', 'book_isbn', 'book_title'])
                ->map(function (Book $book) use ($unavailableBookLoans): array {
                    $openLoan = $unavailableBookLoans->get($book->id);
                    $unavailableReason = $openLoan === null
                        ? null
                        : ($this->isReservation($openLoan) ? 'Reserved' : 'Checked out');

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
        $this->refreshOverdueFines();
        $loan->load([
            'fine' => fn ($query) => $query->whereNull('archived_at')
                ->select(['id', 'loan_id', 'calculated_fine', 'payment_status']),
        ]);

        return [
            'loan' => $loan,
            ...$this->formOptions($loan),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | LOAN CREATION AND UPDATES
    |--------------------------------------------------------------------------
    */

    public function create(array $data): Loan
    {
        $data = $this->sanitize($data);
        $data['fine_per_day'] = self::DEFAULT_FINE_PER_DAY;
        $data['reserved_at'] = Carbon::parse($data['issue_date'])->startOfDay()->greaterThan(Carbon::today())
            ? Carbon::today()->toDateString()
            : null;
        $this->refreshOverdueFines((int) $data['student_id']);

        return DB::transaction(function () use ($data): Loan {
            $studentId = (int) $data['student_id'];
            $willBeActive = empty($data['return_date'] ?? null);
            $this->assertStudentCanBorrow($studentId, null, $willBeActive);
            $this->refreshMissedPickups($studentId);

            if ($this->isFutureReservationDate($data['issue_date'])) {
                $this->assertStudentCanReserve($studentId);
            }

            $bookId = (int) $data['book_id'];

            $this->assertBookAvailable($bookId);

            $loan = Loan::create($data);

            if ($loan->return_date !== null) {
                $this->synchronizeCalculatedFine($loan);
            }

            return $this->presentReservationState($loan);
        });
    }

    public function show(Loan $loan): Loan
    {
        $this->refreshOverdueFines();
        $loan->load([
            'student:id,student_number,student_name',
            'book:id,publisher_id,book_isbn,book_title',
            'book.publisher:id,publisher_name',
            'fine' => fn ($query) => $query->whereNull('archived_at')
                ->select(['id', 'loan_id', 'calculated_fine', 'payment_status']),
        ]);

        return $this->presentReservationState($loan);
    }

    public function update(Loan $loan, array $data): bool
    {
        $data = $this->sanitize($data);
        $data['fine_per_day'] = self::DEFAULT_FINE_PER_DAY;
        $paymentStatus = $data['payment_status'] ?? null;
        unset($data['payment_status']);
        $this->refreshOverdueFines((int) ($data['student_id'] ?? $loan->student_id));

        return DB::transaction(function () use ($loan, $data, $paymentStatus): bool {
            $loan = Loan::query()->lockForUpdate()->findOrFail($loan->getKey());
            if (array_key_exists('issue_date', $data)) {
                $issueDate = Carbon::parse($data['issue_date'])->startOfDay();
                if ($issueDate->greaterThan(Carbon::today())) {
                    $data['reserved_at'] = $loan->reserved_at?->toDateString()
                        ?? ($this->isReservation($loan)
                            ? $this->reservationDate($loan)->toDateString()
                            : Carbon::today()->toDateString());
                } else {
                    $data['reserved_at'] = null;
                }
            }
            if ($paymentStatus !== null) {
                $loan->student()->lockForUpdate()->firstOrFail();
            }

            $studentId = (int) ($data['student_id'] ?? $loan->student_id);
            $bookId = (int) ($data['book_id'] ?? $loan->book_id);
            $returnDate = array_key_exists('return_date', $data) ? $data['return_date'] : $loan->return_date;
            $issueDate = Carbon::parse($data['issue_date'] ?? $loan->issue_date)->startOfDay();

            $reopeningLoan = $loan->return_date !== null && empty($returnDate);
            $changingActiveBook = empty($returnDate) && $bookId !== (int) $loan->book_id;
            $willBeReservation = empty($returnDate) && $issueDate->greaterThan(Carbon::today());
            $sameReservation = $willBeReservation
                && $this->isReservation($loan)
                && $loan->return_date === null
                && $studentId === (int) $loan->student_id
                && $bookId === (int) $loan->book_id
                && $issueDate->toDateString() === $this->reservationDate($loan)->toDateString();
            $creatingReservation = $willBeReservation && ! $sameReservation;

            if ($studentId !== (int) $loan->student_id || $reopeningLoan || $changingActiveBook || $creatingReservation) {
                $this->assertStudentCanBorrow($studentId, $loan, empty($returnDate));
            }

            if ($creatingReservation) {
                $this->refreshMissedPickups($studentId);
                $this->assertStudentCanReserve($studentId);
            }

            if (empty($returnDate)) {
                $this->assertBookAvailable($bookId, $loan);
            }

            $loan->update($data);
            $this->synchronizeCalculatedFine($loan);

            if ($paymentStatus !== null && ($loan->return_date !== null || $this->isOverdueWhileOut($loan))) {
                $fine = $loan->fine()->whereNull('archived_at')->lockForUpdate()->first();

                if ($fine) {
                    $fine->update(['payment_status' => strtolower((string) $paymentStatus)]);
                }
            }

            return true;
        });
    }

    /*
    |--------------------------------------------------------------------------
    | FINE PAYMENT
    |--------------------------------------------------------------------------
    */

    public function updateFinePaymentStatus(Fine $fine, string $paymentStatus): void
    {
        DB::transaction(function () use ($fine, $paymentStatus): void {
            $loan = Loan::query()->lockForUpdate()->findOrFail($fine->loan_id);
            $loan->student()->lockForUpdate()->firstOrFail();
            if ($loan->archived_at !== null || ($loan->return_date === null && ! $this->isOverdueWhileOut($loan))) {
                throw ValidationException::withMessages([
                    'payment_status' => 'A fine can only be updated after its book is returned or while an overdue book is still out.',
                ]);
            }

            $this->synchronizeCalculatedFine($loan);
            $lockedFine = $loan->fine()
                ->whereNull('archived_at')
                ->lockForUpdate()
                ->firstOrFail();

            $lockedFine->update(['payment_status' => $paymentStatus]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | RESERVATION PICKUP
    |--------------------------------------------------------------------------
    */

    public function markPickedUp(Loan $loan): void
    {
        $this->refreshOverdueFines((int) $loan->student_id);

        DB::transaction(function () use ($loan): void {
            $lockedLoan = Loan::query()->lockForUpdate()->findOrFail($loan->getKey());
            if ($lockedLoan->return_date !== null || ! $this->isReservation($lockedLoan)) {
                throw ValidationException::withMessages([
                    'loan' => 'This reservation has already been picked up or closed.',
                ]);
            }

            $today = Carbon::today();
            $reservationDate = $this->reservationDate($lockedLoan);
            $pickupDeadline = $this->pickupDeadline($reservationDate);

            if ($today->lessThan($reservationDate)) {
                throw ValidationException::withMessages([
                    'loan' => 'This reservation is not ready for pickup yet.',
                ]);
            }

            if ($today->greaterThan($pickupDeadline)) {
                throw ValidationException::withMessages([
                    'loan' => 'This reservation has expired and the book is available again.',
                ]);
            }

            $this->assertBookAvailable((int) $lockedLoan->book_id, $lockedLoan);
            $issueDate = Carbon::parse($lockedLoan->issue_date)->startOfDay();
            $loanDuration = max(0, (int) $issueDate->diffInDays(Carbon::parse($lockedLoan->due_date)->startOfDay(), false));

            $lockedLoan->forceFill(['archived_at' => now()])->save();
            $this->assertStudentCanBorrow((int) $lockedLoan->student_id, $lockedLoan);

            Loan::create([
                'student_id' => $lockedLoan->student_id,
                'book_id' => $lockedLoan->book_id,
                'issue_date' => $today->toDateString(),
                'due_date' => $today->copy()->addDays($loanDuration)->toDateString(),
                'fine_per_day' => $lockedLoan->fine_per_day,
            ]);

        });
    }

    /*
    |--------------------------------------------------------------------------
    | ARCHIVING
    |--------------------------------------------------------------------------
    */

    public function archive(Loan $loan): void
    {
        DB::transaction(function () use ($loan): void {
            $lockedLoan = Loan::query()->lockForUpdate()->findOrFail($loan->getKey());
            if ($lockedLoan->return_date === null && ! $this->isExpiredReservation($lockedLoan)) {
                throw ValidationException::withMessages([
                    'loan' => 'A loan cannot be archived until the book has been returned or its reservation has expired.',
                ]);
            }

            $hasUnpaidFine = $lockedLoan->fine()
                ->whereNull('archived_at')
                ->where('payment_status', 'unpaid')
                ->exists();

            if ($hasUnpaidFine) {
                throw ValidationException::withMessages([
                    'loan' => 'A loan cannot be archived while its fine is unpaid.',
                ]);
            }

            $updates = ['archived_at' => now()];

            if ($this->isExpiredReservation($lockedLoan) && $lockedLoan->missed_pickup_at === null) {
                $updates['missed_pickup_at'] = now();
            }

            $lockedLoan->forceFill($updates)->save();
        });
    }

    public function restore(Loan $loan): void
    {
        DB::transaction(function () use ($loan): void {
            $lockedLoan = Loan::query()->lockForUpdate()->findOrFail($loan->getKey());
            $lockedLoan->forceFill(['archived_at' => null])->save();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | LOAN AND RESERVATION HELPERS
    |--------------------------------------------------------------------------
    */

    private function activeLoansQuery(): Builder
    {
        return Loan::query()->active();
    }

    private function refreshOverdueFines(?int $studentId = null): void
    {
        $today = Carbon::today()->toDateString();

        DB::transaction(function () use ($today, $studentId): void {
            $overdueLoans = $this->checkedOutLoansQuery()
                ->when($studentId !== null, fn ($query) => $query->where('student_id', $studentId))
                ->where('due_date', '<', $today)
                ->lockForUpdate()
                ->get();

            foreach ($overdueLoans as $loan) {
                $this->synchronizeCalculatedFine($loan);
            }
        });
    }

    private function refreshMissedPickups(?int $studentId = null): void
    {
        $cutoff = Carbon::today()
            ->subDays(self::RESERVATION_PICKUP_DAYS - 1)
            ->toDateString();

        $refresh = function () use ($cutoff, $studentId): void {
            $expiredReservations = Loan::withTrashed()
                ->whereNull('archived_at')
                ->whereNull('return_date')
                ->whereNull('missed_pickup_at')
                ->where('issue_date', '<', $cutoff)
                ->where(function (Builder $query): void {
                    $query->whereNotNull('reserved_at')
                        ->orWhere(function (Builder $query): void {
                            $query->whereNull('reserved_at')
                                ->whereRaw('DATE(created_at) < DATE(issue_date)');
                        });
                })
                ->when($studentId !== null, fn ($query) => $query->where('student_id', $studentId))
                ->lockForUpdate()
                ->get();

            foreach ($expiredReservations as $reservation) {
                $reservation->forceFill(['missed_pickup_at' => now()])->save();
            }
        };

        if (DB::transactionLevel() > 0) {
            $refresh();

            return;
        }

        DB::transaction($refresh);
    }

    private function isFutureReservationDate(string $issueDate): bool
    {
        return Carbon::parse($issueDate)->startOfDay()->greaterThan(Carbon::today());
    }

    private function assertStudentCanReserve(int $studentId): void
    {
        $missedPickups = Loan::withTrashed()
            ->where('student_id', $studentId)
            ->whereNotNull('missed_pickup_at')
            ->count();

        if ($missedPickups >= 2) {
            throw ValidationException::withMessages([
                'student_id' => 'This student has missed two reservation pickups and cannot make future reservations. Same-day checkouts are still allowed.',
            ]);
        }
    }

    private function checkedOutLoansQuery(): Builder
    {
        return Loan::query()->checkedOut();
    }

    private function isOverdueWhileOut(Loan $loan): bool
    {
        return $loan->return_date === null
            && $loan->reserved_at === null
            && $loan->issue_date->lessThanOrEqualTo(Carbon::today())
            && $loan->due_date->lessThan(Carbon::today());
    }

    private function presentReservationState(Loan $loan): Loan
    {
        $isReservation = $this->isReservation($loan);
        $reservationDate = $isReservation ? $this->reservationDate($loan) : null;
        $loan->setAttribute('reservation_status', $this->reservationStatus($loan));
        $loan->setAttribute('reservation_date', $reservationDate?->toDateString());
        $loan->setAttribute('pickup_deadline', $reservationDate ? $this->pickupDeadline($reservationDate)->toDateString() : null);
        $loan->setAttribute('can_pick_up', $loan->reservation_status === 'Reserved'
            && $reservationDate !== null
            && Carbon::today()->greaterThanOrEqualTo($reservationDate));

        return $loan;
    }

    private function reservationStatus(Loan $loan): string
    {
        if ($loan->return_date !== null) {
            return 'Returned';
        }

        if ($this->isExpiredReservation($loan)) {
            return 'Expired';
        }

        return $this->isReservation($loan) ? 'Reserved' : 'Checked out';
    }

    private function isReservation(Loan $loan): bool
    {
        if ($loan->reserved_at !== null) {
            return true;
        }

        return $loan->created_at !== null
            && Carbon::parse($loan->issue_date)->startOfDay()->greaterThan(Carbon::today())
            && Carbon::parse($loan->created_at)->toDateString() < Carbon::parse($loan->issue_date)->toDateString();
    }

    private function isExpiredReservation(Loan $loan): bool
    {
        return $loan->return_date === null
            && $this->isReservation($loan)
            && Carbon::today()->greaterThan($this->pickupDeadline($this->reservationDate($loan)));
    }

    private function reservationDate(Loan $loan): Carbon
    {
        return Carbon::parse($loan->issue_date)->startOfDay();
    }

    private function pickupDeadline(Carbon $reservationDate): Carbon
    {
        return $reservationDate->copy()->addDays(self::RESERVATION_PICKUP_DAYS - 1);
    }

    /*
    |--------------------------------------------------------------------------
    | BORROWING LIMITS AND AVAILABILITY
    |--------------------------------------------------------------------------
    */

    private function assertStudentCanBorrow(int $studentId, ?Loan $except = null, bool $willBeActive = true): void
    {
        $student = Student::query()->whereKey($studentId)->lockForUpdate()->firstOrFail();

        if ($student->archived_at !== null) {
            throw ValidationException::withMessages([
                'student_id' => 'An archived student cannot receive a loan.',
            ]);
        }

        if ($student->user_id !== null && $except?->student_id !== $studentId) {
            throw ValidationException::withMessages([
                'student_id' => 'A librarian account cannot receive a student loan.',
            ]);
        }

        if ($willBeActive) {
            $activeItemCount = $this->activeLoansQuery()
                ->where('student_id', $studentId)
                ->when($except, fn ($query) => $query->where('id', '!=', $except->id))
                ->count();

            if ($activeItemCount >= self::MAX_ACTIVE_ITEMS_PER_STUDENT) {
                throw ValidationException::withMessages([
                    'student_id' => 'A student can have no more than 2 active items (checked out or reserved) at a time.',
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

    private function assertBookAvailable(int $bookId, ?Loan $except = null): void
    {
        $book = $this->lockBook($bookId);

        if ($book->archived_at !== null) {
            throw ValidationException::withMessages([
                'book_id' => 'An archived book cannot be loaned.',
            ]);
        }

        $hasOpenLoan = $this->activeLoansQuery()
            ->where('book_id', $bookId)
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

    /*
    |--------------------------------------------------------------------------
    | CALCULATED FINES
    |--------------------------------------------------------------------------
    */

    private function synchronizeCalculatedFine(Loan $loan): void
    {
        $fine = $loan->fine()->lockForUpdate()->first();

        if ($loan->return_date === null && ($loan->reserved_at !== null || $this->isReservation($loan))) {
            if ($fine && $fine->archived_at === null) {
                $fine->forceFill(['archived_at' => now()])->save();
            }

            return;
        }

        $dueDate = Carbon::parse($loan->due_date)->startOfDay();
        $assessmentDate = $loan->return_date !== null
            ? Carbon::parse($loan->return_date)->startOfDay()
            : Carbon::today();
        $overdueDays = max(0, (int) $dueDate->diffInDays($assessmentDate, false));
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

}
