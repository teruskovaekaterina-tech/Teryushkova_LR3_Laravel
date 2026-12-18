<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $friendIds = $request->attributes->get('api_friend_ids', []);

        return [
            'id' => $this->id,
            'body' => $this->body,
            'user_id' => $this->user_id,
            'laureate_id' => $this->laureate_id,
            'author' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'username' => $this->user->username,
            ]),
            'is_friend' => in_array((int) $this->user_id, $friendIds, true),
            'laureate' => new LaureateResource($this->whenLoaded('laureate')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
