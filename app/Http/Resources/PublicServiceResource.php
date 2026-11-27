<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Only what the public website needs — never leaks admin fields. */
class PublicServiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'title'             => $this->title,
            'slug'              => $this->slug,
            'eyebrow'           => $this->eyebrow,
            'short_description' => $this->short_description,
            'description'       => $this->description,
            'icon'              => $this->icon,
            'image_url'         => $this->image_url,
            'features'          => $this->features ?? [],
            'is_featured'       => $this->is_featured,
            'meta_title'        => $this->meta_title,
            'meta_description'  => $this->meta_description,
        ];
    }
}
