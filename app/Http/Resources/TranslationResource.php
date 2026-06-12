<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TranslationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'locale' => $this->whenLoaded('locale', fn () => $this->locale->code),
            'key' => $this->key,
            'content' => $this->content,
            'tags' => $this->whenLoaded(
                'tags',
                fn () => $this->tags->pluck('name')->values(),
            ),
        ];
    }
}
