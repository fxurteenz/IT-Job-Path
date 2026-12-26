<?php

namespace App\Actions\Admin;

use App\Enums\JobPostingStatus;
use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;

final class FindAdminCompany
{
    public function execute(int|string $companyId): Company
    {
        return Company::query()
            ->with([
                'users' => fn ($users) => $users->orderBy('id'),
                'reviewer:id,name',
            ])
            ->withCount([
                'jobPostings as published_postings_count' => fn (Builder $postings) => $postings
                    ->where('status', JobPostingStatus::Approved),
                'jobPostings as closed_postings_count' => fn (Builder $postings) => $postings
                    ->where('status', JobPostingStatus::Closed),
                'jobPostings as rejected_postings_count' => fn (Builder $postings) => $postings
                    ->where('status', JobPostingStatus::Rejected),
            ])
            ->findOrFail($companyId);
    }
}
