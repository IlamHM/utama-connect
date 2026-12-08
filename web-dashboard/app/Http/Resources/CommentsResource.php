<?php

namespace App\Http\Resources;

use App\Support\RelativeTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommentsResource extends JsonResource
{
    public function toArray($request)
    {
        $votes = $this->votes; // eager-loaded di content controllers

        return [
            "id" => $this->id,
            "user_id" => $this->user_id,
            "author" => $this->user->name ?? "Unknown",
            "avatar" => $this->resolveAvatar(),
            "major" => $this->user->profile->major ?? null,
            "text" => $this->comment,  // rename 'comment' -> 'text' untuk kompatibilitas React
            "time" => RelativeTime::format($this->created_at),
            "sentiment" => $this->sentiment,
            "vote_up_count" => $votes->where('vote', 1)->count(),
            "vote_down_count" => $votes->where('vote', -1)->count(),
            // 'up' | 'down' | null - vote user ini pada komentar
            "user_vote" => optional($votes->firstWhere('user_id', auth()->id()))->vote == 1
                ? 'up'
                : (optional($votes->firstWhere('user_id', auth()->id()))->vote == -1 ? 'down' : null),
        ];
    }

    /** Resolve foto profil penulis menjadi URL absolut. */
    private function resolveAvatar(): ?string
    {
        $picture = $this->user->profile->profile_picture ?? null;

        if (! $picture) {
            return null;
        }

        return preg_match('/^https?:\/\//', $picture)
            ? $picture
            : asset($picture);
    }
}
