<?php

namespace App\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class LogUserLogout
{
    public function __construct()
    {
        //
    }

    public function handle($event)
    {
        $event->user->update(['status' => 'offline']);
    }
}
