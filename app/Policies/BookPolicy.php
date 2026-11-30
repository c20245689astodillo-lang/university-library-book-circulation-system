<?php

namespace App\Policies;

use App\Models\Book;
use App\Models\User;

class BookPolicy
{
    public function create(User $user): bool
    {
        return $user->exists;
    }

    public function update(User $user, Book $book): bool
    {
        return $user->exists && $book->archived_at === null;
    }
}
