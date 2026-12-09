<?php

namespace App\Http\Requests;

use App\Models\Loan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Throwable;

class StoreLoanRequest extends FormRequest
{
    /*
    |--------------------------------------------------------------------------
    | REQUEST AUTHORIZATION
    |--------------------------------------------------------------------------
    */

    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('create', Loan::class);
    }

    /*
    |--------------------------------------------------------------------------
    | LOAN INPUT NORMALIZATION
    |--------------------------------------------------------------------------
    */

    protected function prepareForValidation(): void
    {
        foreach (['student_id', 'book_id', 'issue_date', 'due_date', 'fine_per_day'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $this->merge([$field => trim(strip_tags($value))]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | LOAN VALIDATION
    |--------------------------------------------------------------------------
    */

    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->whereNull('archived_at')->whereNull('user_id')],
            'book_id' => ['required', 'integer', Rule::exists('books', 'id')],
            'issue_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
                'before_or_equal:'.today()->addDays(5)->toDateString(),
            ],
            'due_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:issue_date',
                $this->withinDaysAfter(
                    $this->input('issue_date'),
                    10,
                    'The due date cannot be more than 10 days after the issue date.',
                ),
            ],
            'return_date' => ['prohibited'],
            'fine_per_day' => ['sometimes', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'],
        ];
    }

    public function messages(): array
    {
        return [
            'student_id.required' => 'Choose a student for this loan.',
            'student_id.exists' => 'Choose a student that exists.',
            'book_id.required' => 'Choose a book for this loan.',
            'book_id.exists' => 'Choose a book that exists.',
            'issue_date.required' => 'Enter the issue date.',
            'issue_date.date_format' => 'Enter the issue date in YYYY-MM-DD format.',
            'issue_date.after_or_equal' => 'The issue date cannot be in the past.',
            'issue_date.before_or_equal' => 'Choose an issue date within the next five days.',
            'due_date.required' => 'Enter the due date.',
            'due_date.date_format' => 'Enter the due date in YYYY-MM-DD format.',
            'due_date.after_or_equal' => 'The due date cannot be before the issue date.',
            'return_date.prohibited' => 'A new loan cannot be marked returned. Edit the loan after the book is returned.',
            'fine_per_day.decimal' => 'The daily fine can have no more than two decimal places.',
            'fine_per_day.min' => 'The daily fine cannot be negative.',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | DATE VALIDATION HELPER
    |--------------------------------------------------------------------------
    */

    private function withinDaysAfter(mixed $anchorDate, int $days, string $message): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($anchorDate, $days, $message): void {
            if (! is_string($anchorDate) || ! is_string($value)) {
                return;
            }

            try {
                $anchor = CarbonImmutable::createFromFormat('!Y-m-d', $anchorDate);
                $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);
            } catch (Throwable) {
                return;
            }

            if ($anchor && $date && $date->greaterThan($anchor->addDays($days))) {
                $fail($message);
            }
        };
    }
}
