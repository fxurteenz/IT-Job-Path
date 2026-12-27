<?php

namespace App\Actions\Admin\Skills;

use App\Models\SkillCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class ListSkillCategories
{
    /**
     * @return Collection<int, SkillCategory>
     */
    public function execute(): Collection
    {
        return SkillCategory::query()
            ->withCount([
                'skills as canonical_skills_count' => fn (Builder $skills) => $skills->canonical(),
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->orderBy('id')
            ->get();
    }
}
