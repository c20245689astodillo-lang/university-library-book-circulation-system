<?php

namespace App\Http\Requests;

use App\Models\Student;
use App\Models\User;
use App\Support\StudentNameRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentRequest extends FormRequest
{
    /*
    |--------------------------------------------------------------------------
    | REQUEST AUTHORIZATION
    |--------------------------------------------------------------------------
    */

    public function authorize(): bool
    {
        $user = $this->user();
        $student = $this->route('student');

        return $user instanceof User && $student instanceof Student && $user->can('update', $student);
    }

    /*
    |--------------------------------------------------------------------------
    | STUDENT INPUT NORMALIZATION
    |--------------------------------------------------------------------------
    */

    protected function prepareForValidation(): void
    {
        foreach (['student_number', 'student_name', 'student_email'] as $field) {
            $value = $this->input($field);

            if (! is_string($value)) {
                continue;
            }

            $value = trim(strip_tags($value));

            if ($field === 'student_number') {
                $value = strtoupper($value);
            } elseif ($field === 'student_email') {
                $value = mb_strtolower($value, 'UTF-8');
            }

            $this->merge([$field => $value]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | STUDENT VALIDATION
    |--------------------------------------------------------------------------
    */

    public function rules(): array
    {
        $student = $this->route('student');
        $studentId = $student instanceof Student ? $student->getKey() : null;
        $emailRules = ['required', 'string', 'email', 'max:255', Rule::unique('students', 'student_email')->ignore($studentId)];
        $submittedEmail = mb_strtolower(trim((string) $this->input('student_email')), 'UTF-8');

        if (! ($student instanceof Student) || $submittedEmail !== mb_strtolower($student->student_email, 'UTF-8')) {
            $emailRules[] = 'ends_with:@gmail.com';
        }

        return [
            'student_name' => ['required', 'string', 'max:255', new StudentNameRule],
            'student_email' => $emailRules,
        ];
    }

    public function messages(): array
    {
        return [
            'student_name.required' => 'Enter the student name.',
            'student_name.max' => 'The student name may not be longer than 255 characters.',
            'student_email.required' => 'Enter the student email address.',
            'student_email.email' => 'Enter a valid student email address.',
            'student_email.ends_with' => 'Enter a Gmail address ending in @gmail.com.',
            'student_email.unique' => 'That student email is already registered.',
        ];
    }
}
