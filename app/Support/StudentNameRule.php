<?php

namespace App\Support;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class StudentNameRule implements ValidationRule
{
    /*
    |--------------------------------------------------------------------------
    | STUDENT NAME VALIDATION
    |--------------------------------------------------------------------------
    */

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        if (preg_match('~\p{N}~u', $value) === 1) {
            $fail('Student names cannot contain numbers.');

            return;
        }

        if (! BookTextRules::isValidAuthorName($value)) {
            $fail('Check the student name for unusual or scrambled-looking words, and use letters with common name punctuation only.');
        }
    }
}
