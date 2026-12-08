<?php

namespace App\Models;

use App\Services\LoanService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Loan extends Model
{
    use SoftDeletes;

    /*
    |--------------------------------------------------------------------------
    | MODEL ATTRIBUTES
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'student_id',
        'book_id',
        'issue_date',
        'reserved_at',
        'missed_pickup_at',
        'due_date',
        'return_date',
        'fine_per_day',
    ];

    protected $casts = [
        'issue_date' => 'date:Y-m-d',
        'reserved_at' => 'date:Y-m-d',
        'missed_pickup_at' => 'datetime',
        'due_date' => 'date:Y-m-d',
        'return_date' => 'date:Y-m-d',
        'fine_per_day' => 'decimal:2',
        'archived_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function fine(): HasOne
    {
        return $this->hasOne(Fine::class);
    }

    /*
    |--------------------------------------------------------------------------
    | LOAN STATUS SCOPES
    |--------------------------------------------------------------------------
    */

    public function scopeActive(Builder $query): Builder
    {
        $today = Carbon::today()->toDateString();
        $reservationCutoff = Carbon::today()
            ->subDays(LoanService::RESERVATION_PICKUP_DAYS - 1)
            ->toDateString();

        return $query
            ->whereNull('archived_at')
            ->whereNull('return_date')
            ->where(function (Builder $query) use ($today, $reservationCutoff): void {
                $query->where(function (Builder $query) use ($today): void {
                    $query->whereNull('reserved_at')
                        ->where('issue_date', '<=', $today);
                })->orWhere(function (Builder $query) use ($today, $reservationCutoff): void {
                    $query->where(function (Builder $query) use ($today): void {
                        $query->whereNotNull('reserved_at')
                            ->orWhere(function (Builder $query) use ($today): void {
                                $query->whereNull('reserved_at')
                                    ->where('issue_date', '>', $today)
                                    ->whereRaw('DATE(created_at) < DATE(issue_date)');
                            });
                    })->where('issue_date', '>=', $reservationCutoff);
                });
            });
    }

    public function scopeCheckedOut(Builder $query): Builder
    {
        return $query
            ->whereNull('archived_at')
            ->whereNull('return_date')
            ->whereNull('reserved_at')
            ->where('issue_date', '<=', Carbon::today()->toDateString());
    }
}
