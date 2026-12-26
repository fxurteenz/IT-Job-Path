<?php

namespace App\Actions\Public;

use App\Enums\ApprovalStatus;
use App\Models\JobRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;

final class ListJobRoles
{
    /** @return Collection<int, JobRole> */
    public function execute(array $filters): Collection
    {
        $roles = JobRole::query()
            ->canonical()
            ->withTotalApprovedPostings()
            ->with([
                'category',
                'keywords' => fn ($keywords) => $keywords
                    ->where('status', ApprovalStatus::Approved)
                    ->orderBy('name')
                    ->orderBy('id'),
            ]);

        if (isset($filters['category'])) {
            $roles->whereRelation('category', 'slug', $filters['category']);
        }

        if (isset($filters['q'])) {
            $term = '%'.$filters['q'].'%';

            $roles->where(function (Builder $query) use ($term): void {
                $query
                    ->whereLike('job_roles.name', $term)
                    ->orWhereExists(function (QueryBuilder $sub) use ($term): void {
                        $sub->selectRaw('1')
                            ->from('job_roles as kw')
                            ->whereColumn('kw.canonical_id', 'job_roles.id')
                            ->whereNull('kw.deleted_at')
                            ->where('kw.status', ApprovalStatus::Approved->value)
                            ->where('kw.name', 'like', $term);
                    });
            });
        }

        return $roles->orderBy('job_roles.name')->orderBy('job_roles.id')->get();
    }
}
