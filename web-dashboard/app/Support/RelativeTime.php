<?php

namespace App\Support;

use Carbon\Carbon;

class RelativeTime
{
    /** "Just now" | "X minutes ago" | "X hours ago" | "Yesterday" | "d M Y" */
    public static function format($timestamp): string
    {
        $time = Carbon::parse($timestamp);
        $now = Carbon::now();

        $diffInMinutes = $time->diffInMinutes($now);
        $diffInHours = $time->diffInHours($now);

        if ($diffInMinutes < 1) return 'Just now';
        if ($diffInMinutes < 60) return $diffInMinutes . ' minutes ago';
        if ($diffInHours < 24) return $diffInHours . ' hours ago';
        if ($time->isYesterday()) return 'Yesterday';

        return $time->format('d M Y');
    }
}
