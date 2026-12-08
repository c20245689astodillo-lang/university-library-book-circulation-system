<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Publisher;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    /*
    |--------------------------------------------------------------------------
    | SAMPLE BOOK CATALOG
    |--------------------------------------------------------------------------
    */

    public function run(): void
    {
        $books = [
            ['100-101', 'The Pragmatic Programmer', 'David Thomas and Andrew Hunt', 'Addison-Wesley'],
            ['100-102', 'Clean Code', 'Robert C. Martin', 'Pearson'],
            ['100-103', 'Introduction to Algorithms', 'Thomas H. Cormen', 'MIT Press'],
            ['100-104', 'Database System Concepts', 'Abraham Silberschatz', 'McGraw-Hill'],
            ['100-105', 'The Design of Everyday Things', 'Don Norman', 'Basic Books'],
            ['100-106', 'Learning Web Design', 'Jennifer Robbins', 'O\'Reilly Media'],
            ['100-107', 'Computer Networking: A Top-Down Approach', 'James Kurose', 'Pearson'],
            ['100-108', 'Artificial Intelligence: A Modern Approach', 'Stuart Russell', 'Pearson'],
            ['100-109', 'Operating System Concepts', 'Abraham Silberschatz', 'Wiley'],
            ['100-110', 'The Elements of Statistical Learning', 'Trevor Hastie', 'Springer'],
        ];

        foreach ($books as [$code, $title, $author, $publisherName]) {
            $publisher = Publisher::query()->firstOrCreate(['publisher_name' => $publisherName]);

            Book::query()->firstOrCreate(
                ['book_isbn' => $code],
                [
                    'publisher_id' => $publisher->getKey(),
                    'book_title' => mb_convert_case(mb_strtolower($title, 'UTF-8'), MB_CASE_TITLE, 'UTF-8'),
                    'author_name' => $author,
                ],
            );
        }
    }
}
