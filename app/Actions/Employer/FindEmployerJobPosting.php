<?php

namespace App\Actions\Employer;

use App\Models\JobPosting;
use App\Models\User;

final class FindEmployerJobPosting
{
    public function execute(User $user, int|string $id): JobPosting
    {
        $posting = JobPosting::query()
            ->where('company_id', $user->company_id)
            ->with([
                'jobRole' => fn ($role) => $role->withTrashed()->with(['category', 'canonical.category']),
                'skills' => fn ($skills) => $skills->withTrashed()->with(['category', 'canonical.category']),
            ])
            ->findOrFail($id);

        $posting->is_counted_in_stats = JobPosting::countedInStats()->whereKey($posting->id)->exists();

        return $posting;
    }
}
