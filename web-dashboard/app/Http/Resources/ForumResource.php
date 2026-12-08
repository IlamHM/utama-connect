<?php

namespace App\Http\Resources;

use App\Support\RelativeTime;
use Illuminate\Http\Resources\Json\JsonResource;

class ForumResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'author' => $this->user->name ?? "Unknown",
            'avatar' => $this->resolveAvatar(),
            'major' => $this->user->profile->major ?? null,
            'title' => $this->title,
            'media' => $this->media ? asset($this->media) : null,
            'text' => $this->content,
            'time' => RelativeTime::format($this->created_at),
            'content' => $this->content,
            'vote_up_by_user' => $this->votes->where('user_id', auth()->id())->where('vote', 1)->count() > 0,
            'vote_down_by_user' => $this->votes->where('user_id', auth()->id())->where('vote', -1)->count() > 0,
            'vote_up_count' => $this->vote_up_count,
            'vote_down_count' => $this->vote_down_count,
            'comments_count' => $this->comments_count ?? $this->comments->count(),
            'sentiment' => $this->sentiment,
            // `rating` hanya di-select di query list; null pada single show().
            'rating' => isset($this->rating) ? (float) $this->rating : null,
            // Koleksi eager-loaded terscope; tanpa query per forum.
            'joined_community' => $this->members->isNotEmpty(),
            // members eager-load di-scope ke user saat ini; hitung total via query terpisah.
            'members_count' => $this->members()->count(),
            'comments' => CommentsResource::collection($this->comments)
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
