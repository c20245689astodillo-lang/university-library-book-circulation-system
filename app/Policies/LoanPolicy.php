<?php

namespace App\Policies;

use App\Models\Loan;
use App\Models\User;

class LoanPolicy
{
    /*
    |--------------------------------------------------------------------------
    | LOAN ACCESS RULES
    |--------------------------------------------------------------------------
    */

    public function create(User $user): bool
    {
        return (bool) $user->is_librarian;
    }

    public function view(User $user, Loan $loan): bool
    {
        return (bool) $user->is_librarian;
    }

    public function update(User $user, Loan $loan): bool
    {
        return (bool) $user->is_librarian && $loan->archived_at === null;
    }
}
