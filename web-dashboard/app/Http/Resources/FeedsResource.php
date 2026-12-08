<?php

namespace App\Http\Resources;

use App\Support\RelativeTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FeedsResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            "id" => $this->id,
            "user_id" => $this->user_id,
            "author" => $this->user->name ?? "Unknown",
            "avatar" => $this->resolveAvatar(),
            "title" => $this->title,
            "text" => $this->content,
            "time" => RelativeTime::format($this->created_at),
            "likes" => $this->likes_count,
            "liked_by_user" => $this->likes->contains('user_id', auth()->id()),
            "comments_count" => $this->comments_count ?? $this->comments->count(),
            "sentiment" => $this->sentiment,
            // `rating` hanya di-select di query list; null pada single show().
            "rating" => isset($this->rating) ? (float) $this->rating : null,
            "media" => asset($this->media),
            "comments" => CommentsResource::collection($this->comments),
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
