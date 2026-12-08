<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /*
    |--------------------------------------------------------------------------
    | ADD LIBRARIAN ROLE
    |--------------------------------------------------------------------------
    */

    public function up(): void
    {
        if (! Schema::hasColumn('users', 'is_librarian')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_librarian')->default(false)->after('password');
            });
        }
    }

    /*
    |--------------------------------------------------------------------------
    | REMOVE LIBRARIAN ROLE
    |--------------------------------------------------------------------------
    */

    public function down(): void
    {
        if (Schema::hasColumn('users', 'is_librarian')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('is_librarian');
            });
        }
    }
};
