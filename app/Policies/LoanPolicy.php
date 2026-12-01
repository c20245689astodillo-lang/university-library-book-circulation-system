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

    public function view(User $user, Loan $loan): bool
    {
        return $user->exists && $this->belongsToUser($user, $loan);
    }

    public function update(User $user, Loan $loan): bool
    {
        return $user->exists && $loan->archived_at === null && $this->belongsToUser($user, $loan);
    }

    private function belongsToUser(User $user, Loan $loan): bool
    {
        return $loan->student()->where('student_email', $user->email)->exists();
    }
}
