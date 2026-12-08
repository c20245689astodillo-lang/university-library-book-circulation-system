<?php

namespace App\Providers;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Student;
use App\Models\User;
use App\Policies\BookPolicy;
use App\Policies\LoanPolicy;
use App\Policies\StudentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /*
    |--------------------------------------------------------------------------
    | SERVICE REGISTRATION
    |--------------------------------------------------------------------------
    */

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /*
    |--------------------------------------------------------------------------
    | POLICIES AND ENVIRONMENT SETUP
    |--------------------------------------------------------------------------
    */

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Book::class, BookPolicy::class);
        Gate::policy(Loan::class, LoanPolicy::class);
        Gate::policy(Student::class, StudentPolicy::class);
        Gate::define('access-library', fn (User $user): bool => (bool) $user->is_librarian);

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
