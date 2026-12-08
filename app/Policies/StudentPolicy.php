<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    /*
    |--------------------------------------------------------------------------
    | STUDENT ACCESS RULES
    |--------------------------------------------------------------------------
    */

    public function view(User $user, Student $student): bool
    {
        return (bool) $user->is_librarian;
    }

    public function update(User $user, Student $student): bool
    {
        return (bool) $user->is_librarian;
    }

    public function delete(User $user, Student $student): bool
    {
        return (bool) $user->is_librarian;
    }
}
