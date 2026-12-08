<?php

namespace App\Console\Commands;

use App\Models\Book;
use App\Models\Loan;
use Illuminate\Console\Command;

class SoftDeleteExpiredArchives extends Command
{
    protected $signature = 'archives:soft-delete-expired';

    protected $description = 'Soft-delete books and loans archived more than one month ago';

    /*
    |--------------------------------------------------------------------------
    | EXPIRE OLD ARCHIVES
    |--------------------------------------------------------------------------
    */

    public function handle(): int
    {
        $cutoff = now()->subMonthNoOverflow();
        $deletedAt = now();

        $counts = [
            'books' => Book::query()
                ->whereNotNull('archived_at')
                ->where('archived_at', '<=', $cutoff)
                ->update(['deleted_at' => $deletedAt, 'updated_at' => $deletedAt]),
            'loans' => Loan::query()
                ->whereNotNull('archived_at')
                ->where('archived_at', '<=', $cutoff)
                ->update(['deleted_at' => $deletedAt, 'updated_at' => $deletedAt]),
        ];

        $this->info("Soft-deleted {$counts['books']} archived books and {$counts['loans']} archived loans.");

        return self::SUCCESS;
    }
}
