<?php

namespace App\Actions\Public;

use App\Models\Skill;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class ListApprovedSkills
{
    /** @return Collection<int, Skill> */
    public function execute(array $filters): Collection
    {
        $skills = Skill::query()->canonical()
            ->select('skills.*')
            ->join('skill_categories', 'skill_categories.id', '=', 'skills.skill_category_id')
            ->with(['category', 'levelDescriptions']);

        if (isset($filters['category'])) {
            $skills->where('skill_categories.slug', $filters['category']);
        }

        if (isset($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $skills->where(fn (Builder $query) => $query
                ->whereLike('skills.name', $term)
                ->orWhereLike('skills.description', $term));
        }

        return $skills->orderBy('skill_categories.sort_order')
            ->orderBy('skills.name')
            ->orderBy('skills.id')
            ->get();
    }
}
