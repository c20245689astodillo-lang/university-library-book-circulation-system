<?php

namespace App\Http\Requests;

use App\Models\Book;
use App\Models\User;
use App\Support\BookTextRules;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookRequest extends FormRequest
{
    /*
    |--------------------------------------------------------------------------
    | REQUEST AUTHORIZATION
    |--------------------------------------------------------------------------
    */

    public function authorize(): bool
    {
        $user = $this->user();
        $book = $this->route('book');

        return $user instanceof User && $book instanceof Book && $user->can('update', $book);
    }

    /*
    |--------------------------------------------------------------------------
    | INPUT NORMALIZATION
    |--------------------------------------------------------------------------
    */

    protected function prepareForValidation(): void
    {
        foreach (['publisher_name', 'book_isbn', 'book_title', 'author_name'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $normalized = trim(strip_tags($value));

                if (in_array($field, ['publisher_name', 'book_title', 'author_name'], true)) {
                    $normalized = $this->sentenceCase($normalized);
                }

                if ($field === 'book_title') {
                    $normalized = BookTextRules::titleCase($normalized);
                }

                $this->merge([$field => $field === 'book_isbn' ? strtoupper($normalized) : $normalized]);
            }
        }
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
    | BOOK UPDATE VALIDATION
    |--------------------------------------------------------------------------
    */

    public function rules(): array
    {
        $book = $this->route('book');

        return [
            'publisher_id' => ['nullable', 'integer', Rule::exists('publishers', 'id')],
            'publisher_name' => ['required_without:publisher_id', 'nullable', 'string', 'max:255', $this->publisherNameRule()],
            'book_isbn' => [
                'required', 'string', 'max:20', 'regex:/^(?:[0-9]{1,3}-[0-9]{1,4}|[0-9]+(?:-[0-9]+)*(?:-?X)?)$/i',
                $this->isbnRule(),
                Rule::unique('books', 'book_isbn')->ignore($book?->id),
            ],
            'book_title' => ['required', 'string', 'max:255', $this->bookTitleRule(), $this->uniqueTitleRule($book instanceof Book ? $book : null)],
            'author_name' => ['required', 'string', 'max:255', $this->authorNameRule()],
        ];
    }

    public function messages(): array
    {
        return [
            'publisher_id.exists' => 'Choose a publisher that exists.',
            'publisher_name.required_without' => 'Choose an existing publisher or type a new publisher name.',
            'publisher_name.string' => 'The publisher name must be text.',
            'publisher_name.max' => 'The publisher name may not be longer than 255 characters.',
            'book_isbn.required' => 'Enter the book ISBN.',
            'book_isbn.string' => 'The ISBN must be text.',
            'book_isbn.max' => 'The ISBN may not be longer than 20 characters.',
            'book_isbn.regex' => 'Enter a project code with 1 to 3 digits before the hyphen and 1 to 4 after, such as 789-90 or 568-0012, or a valid ISBN.',
            'book_isbn.unique' => 'That ISBN is already assigned to another book.',
            'book_title.required' => 'Enter the book title.',
            'book_title.string' => 'The book title must be text.',
            'book_title.max' => 'The book title may not be longer than 255 characters.',
            'author_name.required' => 'Enter the author name.',
            'author_name.string' => 'The author name must be text.',
            'author_name.max' => 'The author name may not be longer than 255 characters.',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | CUSTOM TEXT VALIDATION
    |--------------------------------------------------------------------------
    */

    private function isbnRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || preg_match('/^\d{1,3}-\d{1,4}$/', $value) === 1) {
                return;
            }

            $isbn = strtoupper(str_replace('-', '', $value));

            if (preg_match('/^\d{9}[\dX]$/', $isbn) === 1) {
                $sum = 0;

                for ($index = 0; $index < 10; $index++) {
                    $digit = $isbn[$index] === 'X' ? 10 : (int) $isbn[$index];
                    $sum += $digit * (10 - $index);
                }

                if ($sum % 11 === 0) {
                    return;
                }
            } elseif (preg_match('/^(978|979)\d{10}$/', $isbn) === 1) {
                $sum = 0;

                for ($index = 0; $index < 12; $index++) {
                    $sum += (int) $isbn[$index] * ($index % 2 === 0 ? 1 : 3);
                }

                if ((10 - ($sum % 10)) % 10 === (int) $isbn[12]) {
                    return;
                }
            }

            $fail('Enter a project code with 1 to 3 digits before the hyphen and 1 to 4 after, such as 789-90 or 568-0012, or a valid ISBN-10/13 with a correct check digit.');
        };
    }

    private function authorNameRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value)) {
                return;
            }

            if (preg_match('~\p{N}~u', $value) === 1) {
                $fail('Author names cannot contain numbers.');

                return;
            }

            if (preg_match('~^[\p{L}\p{M}]+(?:[ .,\x27\x{2019}\-]+[\p{L}\p{M}]+)*\.?$~u', $value) !== 1) {
                $fail('Enter an author name using letters, spaces, and common name punctuation only.');

                return;
            }

            if (preg_match('~(\p{L})\1{4,}~iu', $value) === 1) {
                $fail('The author name cannot contain five or more repeated letters.');

                return;
            }

            if (BookTextRules::hasUnusualAuthorVowelSequence($value)) {
                $fail('The author name contains an unusual vowel sequence; check it for typing errors.');

                return;
            }

            if ($this->hasSuspiciousLetterSequence($value)) {
                $fail('The author name contains an unusual letter sequence; check it for typing errors.');
            }
        };
    }

    private function bookTitleRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value)) {
                return;
            }

            if (preg_match('~\p{N}~u', $value) === 1) {
                $fail('Book titles cannot contain numbers.');

                return;
            }

            if (preg_match('~^[\p{L}\p{M}\s.,:;!?&\x27\x{2019}"()\[\]/_#@+\-]+$~u', $value) !== 1) {
                $fail('Use letters, spaces, and common title punctuation only.');

                return;
            }

            if (preg_match('~\p{L}~u', $value) !== 1) {
                $fail('Book titles must contain at least one letter.');

                return;
            }

            if (preg_match('~(\p{L})\1{4,}~iu', $value) === 1) {
                $fail('The title cannot contain five or more repeated letters.');

                return;
            }

            if (preg_match('~(\p{N})\1{2,}~u', $value) === 1) {
                $fail('The title cannot repeat the same digit three or more times in a row.');

                return;
            }

            if ($this->hasLongNumber($value)) {
                $fail('Numbers in the title may not contain more than three digits in a row.');

                return;
            }

            if ($this->hasSuspiciousLetterSequence($value)) {
                $fail('The title contains an unusual letter sequence; check it for typing errors.');

                return;
            }

            if ($this->hasScrambledTitleWord($value)) {
                $fail('The title contains a scrambled-looking word; enter recognizable book title words.');
            }
        };
    }

    private function hasScrambledTitleWord(string $value): bool
    {
        $words = preg_split('~[^A-Za-z]+~', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($words as $word) {
            if (strlen($word) >= 7 && preg_match('~j[bcdfghjklmnpqrstvwxyz]~i', $word) === 1) {
                return true;
            }
        }

        return false;
    }

    private function publisherNameRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || $value === '') {
                return;
            }

            if (preg_match('~\p{N}~u', $value) === 1) {
                $fail('Publisher names cannot contain numbers.');

                return;
            }

            if (preg_match('~^[\p{L}\p{M}]+(?:[ .,&\x27\x{2019}()/\-]+[\p{L}\p{M}]+)*\.?$~u', $value) !== 1) {
                $fail('Enter a publisher name using letters and common publisher punctuation only.');

                return;
            }

            if (preg_match('~(\p{L})\1{4,}~iu', $value) === 1) {
                $fail('Publisher names cannot contain five or more repeated letters.');

                return;
            }

            if (BookTextRules::hasUnusualPublisherVowelSequence($value)) {
                $fail('The publisher name contains an unusual letter sequence; check it for typing errors.');

                return;
            }

            if ($this->hasSuspiciousLetterSequence($value)) {
                $fail('The publisher name contains an unusual letter sequence; check it for typing errors.');
            }
        };
    }

    private function uniqueTitleRule(?Book $book): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($book): void {
            if (! is_string($value)) {
                return;
            }

            $title = mb_strtolower(trim($value), 'UTF-8');

            // Existing duplicate titles can still be edited in other fields.
            if ($book && $title === mb_strtolower(trim($book->book_title), 'UTF-8')) {
                return;
            }

            $query = Book::query()
                ->whereRaw('LOWER(book_title) = ?', [$title]);

            if ($book) {
                $query->where('id', '!=', $book->getKey());
            }

            if ($query->exists()) {
                $fail('A book with this title already exists in the catalog.');
            }
        };
    }

    private function hasSuspiciousLetterSequence(string $value): bool
    {
        $words = preg_split('~[^\p{L}\p{M}]+~u', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($words as $word) {
            if (preg_match('~^[\p{Latin}\p{M}]+$~u', $word) !== 1) {
                continue;
            }

            if (in_array(mb_strtolower($word, 'UTF-8'), ['mapeh', 'css'], true)) {
                continue;
            }

            $normalizedWord = mb_strtolower($word, 'UTF-8');

            if (
                mb_strlen($word, 'UTF-8') <= 4 &&
                preg_match('~(?:[bcdfghjklmnpqrstvwxyz]j|j[bcdfghjklmnpqrstvwxyz])~i', $word) === 1 &&
                ! in_array($normalizedWord, ['bj', 'dj', 'jr'], true)
            ) {
                return true;
            }

            if (
                preg_match('~hd~i', $word) === 1 ||
                preg_match('~(?:br|dh|eh|agh)$~i', $word) === 1
            ) {
                return true;
            }

            if (
                mb_strlen($word, 'UTF-8') >= 7 &&
                preg_match('~j[bcdfghjklmnpqrstvwxyz]~i', $word) === 1
            ) {
                return true;
            }

            if (
                preg_match('~gh$~i', $word) === 1 &&
                preg_match('~(?:augh|eigh|igh|ough)$~i', $word) !== 1
            ) {
                return true;
            }

            $hasVowel = preg_match('~[aeiouy]~i', $word) === 1;

            if (preg_match('~^[A-Za-z]{5,}$~', $word) === 1 && ! $hasVowel) {
                return true;
            }

            $clusterWord = preg_replace('~^mc(?=[a-z])~i', 'mc-', $word) ?? $word;

            if (preg_match_all('~[bcdfghjklmnpqrstvwxz]{3,}~i', $clusterWord, $matches) > 0) {
                $commonClusters = ['chr', 'cks', 'ckw', 'cts', 'ght', 'ksh', 'lch', 'lds', 'lfs', 'lks', 'lls', 'lms', 'lps', 'lts', 'lth', 'mpl', 'mpt', 'mpst', 'nch', 'nds', 'ndr', 'ngl', 'ngs', 'ngst', 'ngth', 'ngths', 'nks', 'nps', 'ntr', 'ntl', 'nts', 'ppl', 'phr', 'rch', 'rds', 'rks', 'rld', 'rms', 'rns', 'rps', 'rst', 'rth', 'rths', 'rts', 'sch', 'schm', 'schw', 'scr', 'shr', 'sph', 'spl', 'spr', 'str', 'sts', 'tch', 'thr', 'xth'];

                foreach ($matches[0] as $cluster) {
                    if (! in_array(strtolower($cluster), $commonClusters, true)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    private function hasLongNumber(string $value): bool
    {
        return preg_match('~\p{N}{4,}~u', $value) === 1;
    }
}
