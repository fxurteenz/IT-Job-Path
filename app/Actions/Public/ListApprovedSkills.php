<?php

namespace App\Actions\Public;

use App\Enums\ApprovalStatus;
use App\Models\Skill;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;

final class ListApprovedSkills
{
    /** @return Collection<int, Skill> */
    public function execute(array $filters): Collection
    {
        $skills = Skill::query()
            ->canonical()
            ->select('skills.*')
            ->join('skill_categories', 'skill_categories.id', '=', 'skills.skill_category_id')
            ->with([
                'category',
                'levelDescriptions',
                'keywords' => fn ($keywords) => $keywords
                    ->where('status', ApprovalStatus::Approved)
                    ->orderBy('name')
                    ->orderBy('id'),
            ]);

        if (isset($filters['category'])) {
            $skills->where('skill_categories.slug', $filters['category']);
        }

        if (isset($filters['q'])) {
            $term = '%'.$filters['q'].'%';

            $skills->where(function (Builder $query) use ($term): void {
                $query
                    ->whereLike('skills.name', $term)
                    ->orWhereLike('skills.description', $term)
                    ->orWhereExists(function (QueryBuilder $sub) use ($term): void {
                        $sub->selectRaw('1')
                            ->from('skills as kw')
                            ->whereColumn('kw.canonical_id', 'skills.id')
                            ->whereNull('kw.deleted_at')
                            ->where('kw.status', ApprovalStatus::Approved->value)
                            ->where('kw.name', 'like', $term);
                    });
            });
        }

        return $skills
            ->orderBy('skill_categories.sort_order')
            ->orderBy('skills.name')
            ->orderBy('skills.id')
            ->get();
    }
}
