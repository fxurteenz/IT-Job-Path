<?php

namespace App\Http\Resources\V1;

use App\Enums\SkillLevel;
use App\Models\Skill;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Skill */
final class SkillOptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $descriptions = $this->levelDescriptions->pluck('description', 'level.value');
        $levels = [];

        foreach (SkillLevel::cases() as $level) {
            $levels[$level->value] = $descriptions->get($level->value) ?? $level->label();
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'category' => $this->category->only(['id', 'name', 'slug', 'sort_order']),
            'keywords' => $this->keywords->map(fn (Skill $keyword): array => [
                'id' => $keyword->id,
                'name' => $keyword->name,
            ])->values()->all(),
            // ป้องกัน JsonResource เรียงคีย์ตัวเลขใหม่เป็น 0–4
            'level_descriptions' => (object) $levels,
        ];
    }
}
