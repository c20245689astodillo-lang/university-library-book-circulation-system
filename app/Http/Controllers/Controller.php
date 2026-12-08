<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    /*
    |--------------------------------------------------------------------------
    | SHARED AUTHORIZATION SUPPORT
    |--------------------------------------------------------------------------
    */

    use AuthorizesRequests;
}
