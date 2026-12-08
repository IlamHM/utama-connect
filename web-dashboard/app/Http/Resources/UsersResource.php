<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class UsersResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'roles_id' => $this->roles->first()?->id,
            'username' => $this->username,
            'name' => $this->name,
            'email' => $this->email,
            'status' => $this->status,
            'folder_id' => $this->folder_id,
            'followers' => $this->whenLoaded('followers', fn () => $this->followers()->count(), $this->followers()->count()),
            'following' => $this->whenLoaded('following', fn () => $this->following()->count(), $this->following()->count()),
            'profile' => [
                'bio' => $this->profile->bio ?? null,
                'major' => $this->profile->major ?? null,
                'profile_picture' => $this->profile->profile_picture
                    ? (preg_match('/^https?:\/\//', $this->profile->profile_picture)
                        ? $this->profile->profile_picture
                        : asset($this->profile->profile_picture))
                    : null,
            ],
            'created_at' => $this->created_at->format('d/m/Y'),
            'updated_at' => $this->updated_at->format('d/m/Y'),
        ];
    }
}
