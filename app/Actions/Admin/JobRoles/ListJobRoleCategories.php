<?php

namespace App\Actions\Admin\JobRoles;

use App\Models\JobRoleCategory;
use Illuminate\Database\Eloquent\Collection;

final class ListJobRoleCategories
{
    public function execute(): Collection
    {
        return JobRoleCategory::query()->withCount(['jobRoles as canonical_job_roles_count' => fn ($q) => $q->canonical()])->orderBy('sort_order')->orderBy('name')->orderBy('id')->get();
    }
}
