<?php

namespace App\Actions\Employer;

use App\Models\JobPosting;
use App\Models\User;

final class FindEmployerJobPosting
{
    public function execute(User $user, int|string $id): JobPosting
    {
        return JobPosting::query()
            ->where('company_id', $user->company_id)
            ->with([
                'jobRole' => fn ($role) => $role->withTrashed()->with('category'),
                'skills' => fn ($skills) => $skills->withTrashed()->with('category'),
            ])
            ->findOrFail($id);
    }
}
