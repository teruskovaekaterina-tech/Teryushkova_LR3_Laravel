<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LaureateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $friendIds = $request->attributes->get('api_friend_ids', []);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'birth_date' => $this->birth_date?->format('Y-m-d'),
            'citizenship' => $this->citizenship,
            'award_year' => $this->award_year,
            'works' => $this->works,
            'image_url' => $this->image_path ? asset('storage/'.$this->image_path) : null,
            'user_id' => $this->user_id,
            'owner' => $this->whenLoaded('user', fn () => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'username' => $this->user->username,
            ] : null),
            'is_friend' => $this->user_id !== null
                && in_array((int) $this->user_id, $friendIds, true),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
