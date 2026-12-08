<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /*
    |--------------------------------------------------------------------------
    | CREATE STUDENTS TABLE
    |--------------------------------------------------------------------------
    */

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('student_number', 20)->unique();
            $table->string('student_name');
            $table->string('student_email')->unique();
            $table->timestamp('archived_at')->nullable()->index();
            $table->timestamps();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | REMOVE STUDENTS TABLE
    |--------------------------------------------------------------------------
    */

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
