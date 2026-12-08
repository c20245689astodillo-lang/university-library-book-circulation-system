<?php

namespace App\Http\Requests;

use App\Models\Fine;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFineRequest extends FormRequest
{
    /*
    |--------------------------------------------------------------------------
    | PAYMENT STATUS AUTHORIZATION
    |--------------------------------------------------------------------------
    */

    public function authorize(): bool
    {
        $user = $this->user();
        $fine = $this->route('fine');
        $loan = $fine instanceof Fine ? $fine->loan : null;
        $isOverdueWhileOut = $loan instanceof Loan
            && $loan->return_date === null
            && $loan->reserved_at === null
            && $loan->issue_date->lessThanOrEqualTo(today())
            && $loan->due_date->lessThan(today());

        return $user instanceof User
            && $fine instanceof Fine
            && $fine->archived_at === null
            && $loan instanceof Loan
            && ($loan->return_date !== null || $isOverdueWhileOut)
            && $user->can('update', $loan);
    }

    /*
    |--------------------------------------------------------------------------
    | PAYMENT STATUS VALIDATION
    |--------------------------------------------------------------------------
    */

    public function rules(): array
    {
        return [
            'payment_status' => ['required', Rule::in(['paid', 'unpaid'])],
        ];
    }
}
