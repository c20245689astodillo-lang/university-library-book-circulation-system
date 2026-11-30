<?php

namespace App\Policies;

use App\Models\Loan;
use App\Models\User;

class LoanPolicy
{
    public function create(User $user): bool
    {
        return $user->exists;
    }

    public function update(User $user, Loan $loan): bool
    {
        return $user->exists && $loan->archived_at === null;
    }
}
