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

    public function create(User $user): bool
    {
        return (bool) $user->is_librarian;
    }

    public function view(User $user, Student $student): bool
    {
        return (bool) $user->is_librarian;
    }

    public function update(User $user, Student $student): bool
    {
        return (bool) $user->is_librarian && $student->archived_at === null && $student->user_id === null;
    }

    public function archive(User $user, Student $student): bool
    {
        return (bool) $user->is_librarian && $student->archived_at === null && $student->user_id === null;
    }

    public function restore(User $user, Student $student): bool
    {
        return (bool) $user->is_librarian && $student->archived_at !== null && $student->user_id === null;
    }

    public function delete(User $user, Student $student): bool
    {
        return (bool) $user->is_librarian;
    }
}
