<?php

namespace App\Http\Resources\V1;

use App\Models\JobRole;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin JobRole */
final class JobRoleSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'category' => $this->category->only(['id', 'name', 'slug']),
            'keywords' => $this->keywords->map(fn (JobRole $keyword): array => [
                'id' => $keyword->id,
                'name' => $keyword->name,
            ])->values()->all(),
            'total_approved_postings' => (int) $this->total_approved_postings,
        ];
    }
}
