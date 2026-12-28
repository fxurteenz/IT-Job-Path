<?php

namespace App\Actions\Admin\JobRoles;

use App\Models\JobRole;

final class ListAdminJobRoles
{
    public function execute(array $filters): array
    {
        $pending = ($filters['group'] ?? 'canonical') === 'unmapped';
        $main = JobRole::query()->canonical();
        $terms = JobRole::query()->unmapped();
        $counts = ['canonical' => $main->count(), 'unmapped' => $terms->count()];

        if (isset($filters['category_id'])) {
            $main->where('job_role_category_id', $filters['category_id']);
        }
        if (isset($filters['q'])) {
            $pattern = '%'.$filters['q'].'%';
            $main->where(fn ($q) => $q->where('name', 'like', $pattern)->orWhereHas('keywords', fn ($k) => $k->where('name', 'like', $pattern)));
            $terms->where('name', 'like', $pattern);
        }
        $query = $pending
            ? $terms->with('requester.company')->latest()->orderByDesc('id')
            : $main->with(JobRoleSupport::relations())->orderBy('name')->orderBy('id');

        $page = $query->withCount(JobRoleSupport::postingCounts())
            ->paginate($filters['per_page'] ?? 15)->appends($filters);

        return [$page, $counts];
    }
}
