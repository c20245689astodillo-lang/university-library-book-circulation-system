<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | USER REGISTRATION
    |--------------------------------------------------------------------------
    */

    public function create(): Response|RedirectResponse
    {
        return Inertia::render('auth/register');
    }

    public function store(Request $request, AccountService $accounts): RedirectResponse
    {
        $email = $request->input('email');

        if (is_string($email)) {
            $request->merge(['email' => Str::lower(trim($email))]);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = $accounts->register($request->only('name', 'email', 'password'));

        event(new Registered($user));
        Auth::login($user);

        return to_route('dashboard');
    }
}
