<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /*
    |--------------------------------------------------------------------------
    | ASSET VERSIONING
    |--------------------------------------------------------------------------
    */

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /*
    |--------------------------------------------------------------------------
    | SHARED PAGE DATA
    |--------------------------------------------------------------------------
    */

    public function share(Request $request): array
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');

        return array_merge(parent::share($request), [
            'name' => config('app.name'),
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
            ],
            'auth' => [
                'user' => $request->user(),
            ],
        ]);
    }
}
