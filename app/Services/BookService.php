<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Publisher;
use App\Models\User;
use App\Support\BookTextRules;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookService
{
    public function __construct(private LoanService $loans) {}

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

        foreach (['publisher_name', 'book_title', 'author_name'] as $field) {
            if (isset($data[$field]) && is_string($data[$field])) {
                $data[$field] = $field === 'book_title'
                    ? BookTextRules::titleCase($data[$field])
                    : $this->sentenceCase($data[$field]);
            }
        }

        return $data;
    }

    private function sentenceCase(string $value): string
    {
        return preg_replace_callback(
            '~^([^\p{L}]*)(\p{L})(.*)$~us',
            static fn (array $matches): string => $matches[1].mb_strtoupper($matches[2], 'UTF-8').mb_strtolower($matches[3], 'UTF-8'),
            $value,
        ) ?? $value;
    }

    /*
    |--------------------------------------------------------------------------
    | CATALOG AND ARCHIVES
    |--------------------------------------------------------------------------
    */

    public function index(?string $search = null, int $perPage = 10): LengthAwarePaginator
    {
        $search = $this->normalizeSearch($search);

        return Book::query()
            ->select(['id', 'publisher_id', 'book_isbn', 'book_title', 'author_name'])
            ->with('publisher:id,publisher_name')
            ->withCount(['loans as active_loans_count' => function ($query): void {
                $query->active();
            }])
            ->whereNull('archived_at')
            ->when($search !== null && $search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('book_isbn', 'like', '%'.$search.'%')
                        ->orWhere('book_title', 'like', '%'.$search.'%')
                        ->orWhere('author_name', 'like', '%'.$search.'%')
                        ->orWhereHas('publisher', fn ($publisher) => $publisher->where('publisher_name', 'like', '%'.$search.'%'));
                });
            })
            ->orderByRaw("CASE WHEN book_isbn LIKE '100-%' THEN 0 ELSE 1 END")
            ->orderByRaw("CASE WHEN book_isbn LIKE '100-%' THEN CAST(SUBSTR(book_isbn, 5) AS DECIMAL(10, 0)) END")
            ->orderBy('book_isbn')
            ->orderBy('id')
            ->paginate($this->paginationLimit($perPage))
            ->withQueryString();
    }

    public function archivedRecords(string $type, ?string $search = null, int $perPage = 10): LengthAwarePaginator
    {
        $search = $this->normalizeSearch($search);

        return match ($type) {
            'books' => Book::query()
                ->with('publisher:id,publisher_name')
                ->whereNotNull('archived_at')
                ->when($search, fn ($query) => $query->where(function ($query) use ($search): void {
                    $query->where('book_isbn', 'like', '%'.$search.'%')
                        ->orWhere('book_title', 'like', '%'.$search.'%')
                        ->orWhere('author_name', 'like', '%'.$search.'%')
                        ->orWhereHas('publisher', fn ($publisher) => $publisher->where('publisher_name', 'like', '%'.$search.'%'));
                }))
                ->latest('archived_at')->latest('id')->paginate($this->paginationLimit($perPage))->through(fn (Book $book) => [
                    'id' => $book->id,
                    'type' => 'books',
                    'name' => $book->book_title,
                    'book_code' => $book->book_isbn,
                    'author' => $book->author_name,
                    'publisher' => $book->publisher?->publisher_name ?? '—',
                    'archived_at' => $book->archived_at?->toDateString(),
                ]),
            'loans' => Loan::query()
                ->with(['student:id,student_number,student_name', 'book:id,book_isbn,book_title'])
                ->whereNotNull('archived_at')
                ->when($search, fn ($query) => $query->where(function ($query) use ($search): void {
                    $query->whereHas('student', fn ($student) => $student->where('student_number', 'like', '%'.$search.'%')->orWhere('student_name', 'like', '%'.$search.'%'))
                        ->orWhereHas('book', fn ($book) => $book->where('book_isbn', 'like', '%'.$search.'%')->orWhere('book_title', 'like', '%'.$search.'%'));
                }))
                ->latest('archived_at')->latest('id')->paginate($this->paginationLimit($perPage))->through(fn (Loan $loan) => [
                    'id' => $loan->id,
                    'type' => 'loans',
                    'name' => $loan->book?->book_title ?? 'Unknown book',
                    'student_name' => $loan->student?->student_name ?? 'Unknown student',
                    'student_number' => $loan->student?->student_number ?? '—',
                    'issue_date' => $loan->issue_date?->toDateString() ?? '—',
                    'return_date' => $loan->return_date?->toDateString() ?? '—',
                    'archived_at' => $loan->archived_at?->toDateString(),
                ]),
            default => throw ValidationException::withMessages(['type' => 'Choose a valid archive category.']),
        };
    }

    public function archiveRecord(string $type, int $id): void
    {
        switch ($type) {
            case 'books': $this->archive(Book::query()->findOrFail($id));
                break;
            case 'loans': $this->loans->archive(Loan::query()->findOrFail($id));
                break;
            default: abort(404);
        }
    }

    public function restoreRecord(string $type, int $id): void
    {
        switch ($type) {
            case 'books': $this->restore(Book::query()->findOrFail($id));
                break;
            case 'loans': $this->loans->restore(Loan::query()->findOrFail($id));
                break;
            default: abort(404);
        }
    }

    public function publishers(?Publisher $currentPublisher = null): Collection
    {
        return Publisher::query()
            ->whereNull('archived_at')
            ->when($currentPublisher, fn ($query) => $query->orWhere('id', $currentPublisher->getKey()))
            ->orderBy('publisher_name')
            ->get(['id', 'publisher_name'])
            ->filter(fn (Publisher $publisher) => BookTextRules::isValidPublisherName($publisher->publisher_name))
            ->each(fn (Publisher $publisher) => $publisher->setAttribute('publisher_name', $this->sentenceCase($publisher->publisher_name)))
            ->values();
    }

    public function createFormData(): array
    {
        return [
            'publishers' => $this->publishers(),
            'suggestedBookCode' => $this->nextAvailableBookCode(),
            ...$this->formSuggestions(),
        ];
    }

    public function editFormData(Book $book): array
    {
        $book = $this->show($book);

        return [
            'book' => $book,
            'publishers' => $this->publishers($book->publisher),
            ...$this->formSuggestions($book),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | FORM SUGGESTIONS
    |--------------------------------------------------------------------------
    */

    private function formSuggestions(?Book $excludeBook = null): array
    {
        $books = Book::query()
            ->select(['book_title', 'author_name'])
            ->when($excludeBook, fn ($query) => $query->where('id', '!=', $excludeBook->getKey()))
            ->orderBy('book_title')
            ->orderBy('id')
            ->get()
            ->filter(fn (Book $book) => BookTextRules::isValidTitle($book->book_title)
                && BookTextRules::isValidAuthorName($book->author_name));

        return [
            'titleSuggestions' => $books
                ->pluck('book_title')
                ->map(fn (string $title) => BookTextRules::titleCase($title))
                ->unique(fn (string $title) => mb_strtolower($title, 'UTF-8'))
                ->values()
                ->all(),
            'authorSuggestions' => $books
                ->pluck('author_name')
                ->map(fn (string $author) => $this->sentenceCase($author))
                ->unique(fn (string $author) => mb_strtolower($author, 'UTF-8'))
                ->values()
                ->all(),
            'existingBookPairs' => $books
                ->unique(fn (Book $book) => mb_strtolower($book->book_title, 'UTF-8')."\0".mb_strtolower($book->author_name, 'UTF-8'))
                ->map(fn (Book $book) => [
                    'title' => BookTextRules::titleCase($book->book_title),
                    'author' => $this->sentenceCase($book->author_name),
                ])
                ->values()
                ->all(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | BOOK CODE GENERATION
    |--------------------------------------------------------------------------
    */

    public function nextAvailableBookCodes(int $limit = 5): array
    {
        $usedCodes = Book::query()
            ->where('book_isbn', 'like', '100-%')
            ->pluck('book_isbn')
            ->all();
        $usedCodes = array_fill_keys($usedCodes, true);
        $lastNumber = 100;

        foreach (array_keys($usedCodes) as $usedCode) {
            if (preg_match('/^100-(\d+)$/', $usedCode, $matches) !== 1) {
                continue;
            }

            $lastNumber = max($lastNumber, (int) $matches[1]);
        }

        $codes = [];

        for ($number = $lastNumber + 1; $number <= 9999 && count($codes) < $limit; $number++) {
            $code = '100-'.$number;

            if (isset($usedCodes[$code])) {
                continue;
            }

            $codes[] = $code;
        }

        if ($codes !== []) {
            return $codes;
        }

        throw ValidationException::withMessages([
            'book_isbn' => 'All automatically generated book codes are in use.',
        ]);
    }

    public function nextAvailableBookCode(): string
    {
        return $this->nextAvailableBookCodes(1)[0];
    }

    /*
    |--------------------------------------------------------------------------
    | BOOK CREATION AND UPDATES
    |--------------------------------------------------------------------------
    */

    public function create(array $data): Book
    {
        $data = $this->sanitize($data);
        $selectedCode = $data['book_isbn'] ?? null;
        unset($data['book_isbn']);

        return DB::transaction(function () use ($data, $selectedCode): Book {
            // Lock one shared row so simultaneous creates keep codes and title-author pairs unique.
            if (! Publisher::query()->orderBy('id')->lockForUpdate()->first()) {
                User::query()->orderBy('id')->lockForUpdate()->firstOrFail();
            }
            $this->assertUniqueTitleAuthorPair($data);
            $publisher = $this->resolvePublisher($data);
            unset($data['publisher_id'], $data['publisher_name']);
            $data['publisher_id'] = $publisher->getKey();

            $availableCodes = $this->nextAvailableBookCodes();

            if ($selectedCode !== null && $selectedCode !== $availableCodes[0]) {
                throw ValidationException::withMessages([
                    'book_isbn' => 'Choose the next book code in order. Refresh the page to get the current code.',
                ]);
            }

            $data['book_isbn'] = $selectedCode ?? $availableCodes[0];

            return Book::create($data);
        });
    }

    public function show(Book $book): Book
    {
        return $book->load('publisher:id,publisher_name');
    }

    public function archive(Book $book): void
    {
        DB::transaction(function () use ($book): void {
            $lockedBook = Book::query()->lockForUpdate()->findOrFail($book->getKey());

            if ($lockedBook->archived_at !== null) {
                return;
            }

            $hasOpenLoan = $lockedBook->loans()
                ->active()
                ->exists();

            if ($hasOpenLoan) {
                throw ValidationException::withMessages([
                    'book' => 'A book with an active loan or reservation cannot be archived.',
                ]);
            }

            $lockedBook->forceFill(['archived_at' => now()])->save();
        });
    }

    public function restore(Book $book): void
    {
        DB::transaction(function () use ($book): void {
            $lockedBook = Book::query()->lockForUpdate()->findOrFail($book->getKey());
            $lockedBook->forceFill(['archived_at' => null])->save();
        });
    }

    public function hasLoans(Book $book): bool
    {
        return $book->loans()->exists();
    }

    public function update(Book $book, array $data): bool
    {
        $data = $this->sanitize($data);

        return DB::transaction(function () use ($book, $data): bool {
            Publisher::query()->orderBy('id')->lockForUpdate()->firstOrFail();
            $lockedBook = Book::query()->lockForUpdate()->findOrFail($book->getKey());
            $this->assertUniqueTitleAuthorPair($data, $lockedBook->getKey());
            $publisher = $this->resolvePublisher($data, (int) $lockedBook->publisher_id);
            unset($data['publisher_id'], $data['publisher_name']);
            unset($data['book_isbn']);
            $data['publisher_id'] = $publisher->getKey();

            return $lockedBook->update($data);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | PUBLISHER RESOLUTION
    |--------------------------------------------------------------------------
    */

    private function resolvePublisher(array $data, ?int $currentPublisherId = null): Publisher
    {
        $publisherName = trim((string) ($data['publisher_name'] ?? ''));

        if ($publisherName !== '') {
            $publisher = Publisher::query()
                ->whereRaw('LOWER(publisher_name) = ?', [mb_strtolower($publisherName, 'UTF-8')])
                ->lockForUpdate()
                ->first();

            $publisher ??= Publisher::query()->create(['publisher_name' => $publisherName]);
            $errorField = 'publisher_name';
        } elseif (isset($data['publisher_id'])) {
            $publisher = Publisher::query()->lockForUpdate()->findOrFail($data['publisher_id']);
            $errorField = 'publisher_id';
        } elseif ($currentPublisherId !== null) {
            $publisher = Publisher::query()->lockForUpdate()->findOrFail($currentPublisherId);
            $errorField = 'publisher_name';
        } else {
            throw ValidationException::withMessages([
                'publisher_name' => 'Choose an existing publisher or type a new publisher name.',
            ]);
        }

        if ($publisher->archived_at !== null && $publisher->getKey() !== $currentPublisherId) {
            throw ValidationException::withMessages([
                $errorField => 'Choose an active publisher or enter a new publisher name.',
            ]);
        }

        return $publisher;
    }

    /*
    |--------------------------------------------------------------------------
    | DUPLICATE CHECKS
    |--------------------------------------------------------------------------
    */

    private function assertUniqueTitleAuthorPair(array $data, ?int $exceptBookId = null): void
    {
        $title = $data['book_title'] ?? null;
        $author = $data['author_name'] ?? null;

        if (! is_string($title) || ! is_string($author)) {
            return;
        }

        $query = Book::query()
            ->whereRaw('LOWER(book_title) = ?', [mb_strtolower($title, 'UTF-8')])
            ->whereRaw('LOWER(author_name) = ?', [mb_strtolower($author, 'UTF-8')]);

        if ($exceptBookId !== null) {
            $query->where('id', '!=', $exceptBookId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'book_title' => 'This book already exists in the catalog.',
            ]);
        }
    }
}
