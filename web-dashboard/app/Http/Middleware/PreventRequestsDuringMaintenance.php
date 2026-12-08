<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance as Middleware;

class PreventRequestsDuringMaintenance extends Middleware
{
    /** @var array<int, string> URI yang tetap bisa diakses saat maintenance mode. */
    protected $except = [
        //
    ];
}
