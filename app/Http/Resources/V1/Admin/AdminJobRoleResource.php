<?php

namespace App\Http\Resources\V1\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class AdminJobRoleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'category' => $this->category->only(['id', 'name']),
            'keywords' => $this->keywords->map(fn ($term) => [
                'id' => $term->id,
                'name' => $term->name,
                'postings_count' => $term->job_postings_count,
            ])->all(),
            'direct_postings_count' => $this->job_postings_count,
            'total_postings_count' => $this->job_postings_count + $this->keywords->sum('job_postings_count'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
