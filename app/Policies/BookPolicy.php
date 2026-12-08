<?php

namespace App\Policies;

use App\Models\Book;
use App\Models\User;

class BookPolicy
{
    /*
    |--------------------------------------------------------------------------
    | BOOK ACCESS RULES
    |--------------------------------------------------------------------------
    */

    public function create(User $user): bool
    {
        return (bool) $user->is_librarian;
    }

    public function update(User $user, Book $book): bool
    {
        return (bool) $user->is_librarian && $book->archived_at === null;
    }
}
