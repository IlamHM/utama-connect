<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\TrimStrings as Middleware;

class TrimStrings extends Middleware
{
    /** @var array<int, string> Atribut yang tidak di-trim. */
    protected $except = [
        'current_password',
        'password',
        'password_confirmation',
    ];
}
