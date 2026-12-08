<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /*
    |--------------------------------------------------------------------------
    | ADD SOFT DELETE COLUMNS
    |--------------------------------------------------------------------------
    */

    public function up(): void
    {
        foreach (['books', 'loans'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->softDeletes()->index();
            });
        }
    }

    /*
    |--------------------------------------------------------------------------
    | REMOVE SOFT DELETE COLUMNS
    |--------------------------------------------------------------------------
    */

    public function down(): void
    {
        foreach (['books', 'loans'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropSoftDeletes();
            });
        }
    }
};
