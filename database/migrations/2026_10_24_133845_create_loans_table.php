<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /*
    |--------------------------------------------------------------------------
    | CREATE LOANS TABLE
    |--------------------------------------------------------------------------
    */

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->onDelete('cascade');
            $table->foreignId('book_id')->constrained()->onDelete('restrict');
            $table->date('issue_date');
            $table->timestamp('missed_pickup_at')->nullable();
            $table->date('due_date');
            $table->date('return_date')->nullable();
            $table->decimal('fine_per_day', 8, 2)->default(0);
            $table->index(['student_id', 'return_date']);
            $table->index(['student_id', 'missed_pickup_at']);
            $table->timestamp('archived_at')->nullable()->index();
            $table->timestamps();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | REMOVE LOANS TABLE
    |--------------------------------------------------------------------------
    */

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
