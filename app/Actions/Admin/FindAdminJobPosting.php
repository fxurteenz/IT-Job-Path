<?php

namespace App\Actions\Admin;

use App\Enums\JobPostingStatus;
use App\Models\JobPosting;

final class FindAdminJobPosting
{
    public function execute(int|string $jobPostingId): JobPosting
    {
        $posting = JobPosting::query()
            ->where('status', '!=', JobPostingStatus::Draft)
            ->with([
                'company' => fn ($company) => $company->with([
                    'users' => fn ($users) => $users->orderBy('id'),
                ]),
                'reviewer:id,name',
                'jobRole' => fn ($role) => $role->withTrashed()->with(['category', 'canonical.category']),
                'skills' => fn ($skills) => $skills->withTrashed()->with(['canonical']),
            ])
            ->findOrFail($jobPostingId);

        $posting->is_counted_in_stats = JobPosting::query()
            ->countedInStats()
            ->whereKey($posting->id)
            ->exists();

        return $posting;
    }
}
