<?php

namespace App\Http\Resources\V1\Admin;

use App\Models\Skill;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Skill */
final class AdminSkillResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $keywords = $this->keywords->map(fn (Skill $keyword): array => [
            'id' => $keyword->id,
            'name' => $keyword->name,
            'postings_count' => (int) ($keyword->postings_count ?? 0),
        ])->values()->all();

        $directCount = (int) ($this->postings_count ?? 0);
        $keywordsCount = array_sum(array_column($keywords, 'postings_count'));

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'category' => $this->category !== null ? [
                'id' => $this->category->id,
                'name' => $this->category->name,
            ] : null,
            'keywords' => $keywords,
            'direct_postings_count' => $directCount,
            'total_postings_count' => $directCount + $keywordsCount,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
