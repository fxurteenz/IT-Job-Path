<?php

namespace App\Actions\Admin\JobRoles;

use App\Models\JobRoleCategory;
use App\Support\SlugGenerator;
use Illuminate\Support\Facades\Cache;

final class SaveJobRoleCategory
{
    public function execute(array $data, ?int $categoryId = null): JobRoleCategory
    {
        $category = $categoryId === null ? new JobRoleCategory : JobRoleCategory::findOrFail($categoryId);
        if ($category->name !== $data['name']) {
            $category->slug = SlugGenerator::generate(JobRoleCategory::class, $data['name'], 'job-role-category', $category->id);
        }
        $category->name = $data['name'];
        $category->sort_order = $data['sort_order'] ?? $category->sort_order ?? (JobRoleCategory::max('sort_order') + 1);
        $category->save();
        Cache::forget('public_overview');

        return $category->loadCount(['jobRoles as canonical_job_roles_count' => fn ($q) => $q->canonical()]);
    }
}
