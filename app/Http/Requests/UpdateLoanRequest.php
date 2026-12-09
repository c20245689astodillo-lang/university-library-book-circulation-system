<?php

namespace App\Http\Requests;

use App\Models\Loan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Throwable;

class UpdateLoanRequest extends FormRequest
{
    /*
    |--------------------------------------------------------------------------
    | REQUEST AUTHORIZATION
    |--------------------------------------------------------------------------
    */

    public function authorize(): bool
    {
        $user = $this->user();
        $loan = $this->route('loan');

        return $user instanceof User && $loan instanceof Loan && $user->can('update', $loan);
    }

    /*
    |--------------------------------------------------------------------------
    | LOAN INPUT NORMALIZATION
    |--------------------------------------------------------------------------
    */

    protected function prepareForValidation(): void
    {
        foreach (['student_id', 'book_id', 'issue_date', 'due_date', 'return_date', 'fine_per_day', 'payment_status'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $this->merge([$field => trim(strip_tags($value))]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | LOAN UPDATE VALIDATION
    |--------------------------------------------------------------------------
    */

    public function rules(): array
    {
        $loan = $this->route('loan');
        $earliestIssueDate = $loan instanceof Loan
            ? $loan->issue_date->toDateString()
            : today()->toDateString();
        $existingDueDate = $loan instanceof Loan ? $loan->due_date->toDateString() : null;
        $existingIssueDate = $loan instanceof Loan ? $loan->issue_date->toDateString() : null;
        $studentRule = Rule::exists('students', 'id')->whereNull('archived_at');

        if (! ($loan instanceof Loan && (int) $this->input('student_id') === (int) $loan->student_id)) {
            $studentRule->whereNull('user_id');
        }

        return [
            'student_id' => ['required', 'integer', $studentRule],
            'book_id' => ['required', 'integer', Rule::exists('books', 'id')],
            'issue_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:'.$earliestIssueDate,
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
                    $existingDueDate,
                    $existingIssueDate,
                ),
            ],
            'return_date' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:issue_date',
                'before_or_equal:today',
            ],
            'fine_per_day' => ['sometimes', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'],
            'payment_status' => ['sometimes', 'required', Rule::in(['unpaid', 'paid'])],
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
            'issue_date.after_or_equal' => 'The issue date cannot be earlier than its existing date.',
            'issue_date.before_or_equal' => 'Choose an issue date within the next five days.',
            'due_date.required' => 'Enter the due date.',
            'due_date.date_format' => 'Enter the due date in YYYY-MM-DD format.',
            'due_date.after_or_equal' => 'The due date cannot be before the issue date.',
            'return_date.date_format' => 'Enter the return date in YYYY-MM-DD format.',
            'return_date.after_or_equal' => 'The return date cannot be before the issue date.',
            'return_date.before_or_equal' => 'The return date cannot be in the future.',
            'fine_per_day.decimal' => 'The daily fine can have no more than two decimal places.',
            'fine_per_day.min' => 'The daily fine cannot be negative.',
            'payment_status.in' => 'Choose either paid or unpaid.',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | DATE VALIDATION HELPER
    |--------------------------------------------------------------------------
    */

    private function withinDaysAfter(
        mixed $anchorDate,
        int $days,
        string $message,
        ?string $allowedExistingValue = null,
        ?string $allowedExistingAnchor = null,
    ): Closure {
        return function (string $attribute, mixed $value, Closure $fail) use (
            $anchorDate,
            $days,
            $message,
            $allowedExistingValue,
            $allowedExistingAnchor,
        ): void {
            if (! is_string($anchorDate) || ! is_string($value)) {
                return;
            }

            if ($value === $allowedExistingValue && $anchorDate === $allowedExistingAnchor) {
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
