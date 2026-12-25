<?php

namespace App\Actions\Public;

use App\Models\JobRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class ListJobRoles
{
    /** @return Collection<int, JobRole> */
    public function execute(array $filters): Collection
    {
        $roles = JobRole::query()->canonical()->with('category')
            ->withCount([
                'jobPostings as total_approved_postings' => fn (Builder $query) => $query->countedInStats(),
            ]);

        if (isset($filters['category'])) {
            $roles->whereRelation('category', 'slug', $filters['category']);
        }

        if (isset($filters['q'])) {
            $roles->whereLike('name', '%'.$filters['q'].'%');
        }

        return $roles->orderBy('name')->orderBy('id')->get();
    }
}
