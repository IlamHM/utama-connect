<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class UserPolicy
{
    use HandlesAuthorization;

    public function __construct()
    {
        Gate::define('create-users', function ($user) {
            return $user->isAdmin();
        });
    }
}
