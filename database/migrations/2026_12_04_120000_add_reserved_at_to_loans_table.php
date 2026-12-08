<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /*
    |--------------------------------------------------------------------------
    | ADD RESERVATION DATE
    |--------------------------------------------------------------------------
    */

    public function up(): void
    {
        Schema::table('loans', function (Blueprint $table): void {
            $table->date('reserved_at')->nullable()->after('issue_date');
        });
    }

    /*
    |--------------------------------------------------------------------------
    | REMOVE RESERVATION DATE
    |--------------------------------------------------------------------------
    */

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table): void {
            $table->dropColumn('reserved_at');
        });
    }
};
