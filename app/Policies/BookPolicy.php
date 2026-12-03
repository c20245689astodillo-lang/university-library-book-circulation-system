<?php

namespace App\Policies;

use App\Models\Book;
use App\Models\User;

class BookPolicy
{
    public function create(User $user): bool
    {
        return $user->is_librarian;
    }

    public function update(User $user, Book $book): bool
    {
        return $user->is_librarian && $book->archived_at === null;
    }
}
