<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    public function view(User $user, Student $student): bool
    {
        return $user->is_librarian;
    }

    public function update(User $user, Student $student): bool
    {
        return $user->is_librarian;
    }

    public function delete(User $user, Student $student): bool
    {
        return $user->is_librarian;
    }
}
