<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('loans', 'missed_pickup_at')) {
            return;
        }

        Schema::table('loans', function (Blueprint $table) {
            $table->timestamp('missed_pickup_at')->nullable()->after('issue_date');
            $table->index(['student_id', 'missed_pickup_at']);
        });
    }

    public function down(): void
    {
        // Column belongs to the original create_loans_table migration.
    }
};
