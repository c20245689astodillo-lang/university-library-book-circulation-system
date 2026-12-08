<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\FineController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\StudentController;
use App\Services\LoanService;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| PUBLIC PAGE
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

/*
|--------------------------------------------------------------------------
| AUTHENTICATED LIBRARY ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'can:access-library'])->group(function () {
    Route::get('dashboard', function (LoanService $loans) {
        return Inertia::render('dashboard', $loans->dashboardSummary());
    })->name('dashboard');

    Route::get('archives', [BookController::class, 'archives'])->name('archives.index');
    Route::post('archives/{type}/{id}/archive', [BookController::class, 'archiveRecord'])->name('archives.archive');
    Route::post('archives/{type}/{id}/restore', [BookController::class, 'restoreRecord'])->name('archives.restore');
    Route::resource('books', BookController::class)->except(['destroy']);
    Route::get('students/archives', [StudentController::class, 'archives'])->name('students.archives');
    Route::resource('students', StudentController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::post('students/{student}/archive', [StudentController::class, 'archive'])->name('students.archive');
    Route::post('students/{student}/restore', [StudentController::class, 'restore'])->name('students.restore');
    Route::resource('loans', LoanController::class)->except(['destroy']);
    Route::post('loans/{loan}/pickup', [LoanController::class, 'pickup'])->name('loans.pickup');
    Route::patch('fines/{fine}/payment-status', [FineController::class, 'updatePaymentStatus'])->name('fines.payment-status');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
