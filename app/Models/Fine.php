<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Fine extends Model
{
    /*
    |--------------------------------------------------------------------------
    | MODEL ATTRIBUTES
    |--------------------------------------------------------------------------
    */

    protected $fillable = ['loan_id', 'calculated_fine', 'payment_status'];

    protected $casts = [
        'calculated_fine' => 'decimal:2',
        'archived_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | LOAN RELATIONSHIP
    |--------------------------------------------------------------------------
    */

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }
}
