<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /*
    |--------------------------------------------------------------------------
    | SEED LIBRARY DATA
    |--------------------------------------------------------------------------
    */

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(PublisherSeeder::class);
        $this->call([
            StudentSeeder::class,
            BookSeeder::class,
        ]);
    }
}
