<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /** @var array<int, string> URI yang dikecualikan dari verifikasi CSRF. */
    protected $except = [
        'api/*',
    ];
}
