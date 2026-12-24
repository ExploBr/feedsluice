<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserMainResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            //'phone' => $this->phone,
            //'curator_image' => $profile?->curator?->url,
            //'bookmarks_count' => (int) ($this->bookmarks_count ?? $this->bookmarks()->count()),
            //'unread_notifications_count' => (int) ($this->unread_notifications_count ?? $this->unreadMessagesCount()),
        ];

    }
}
