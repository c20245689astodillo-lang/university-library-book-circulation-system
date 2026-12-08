<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Str;

class Student extends Model
{
    /*
    |--------------------------------------------------------------------------
    | MODEL ATTRIBUTES
    |--------------------------------------------------------------------------
    */

    protected $fillable = ['student_number', 'student_name', 'student_email'];

    protected $casts = [
        'archived_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | EMAIL NORMALIZATION
    |--------------------------------------------------------------------------
    */

    public function setStudentEmailAttribute(string $value): void
    {
        $this->attributes['student_email'] = Str::lower(trim($value));
    }

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function fines(): HasManyThrough
    {
        return $this->hasManyThrough(Fine::class, Loan::class);
    }
}
