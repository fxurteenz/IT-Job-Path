<?php

namespace App\Actions\Admin;

use App\Enums\ApprovalStatus;
use App\Enums\JobPostingStatus;
use App\Models\Company;
use App\Models\JobPosting;
use App\Models\JobRole;
use App\Models\Skill;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class GetAdminOverview
{
    private const LIMIT = 5;

    public function __construct(private readonly ListAdminJobPostings $listPostings) {}

    /** @return array<string, mixed> */
    public function execute(): array
    {
        $postings = $this->listPostings->execute(['per_page' => self::LIMIT]);
        $skills = Skill::query()->unmapped();
        $roles = JobRole::query()->unmapped();

        return [
            'queues' => [
                'unmapped_skills_count' => $skills->count(),
                'unmapped_job_roles_count' => $roles->count(),
                'postings_pending_mapping_count' => $this->pendingMappingCount(),
            ],
            'totals' => [
                'published_postings_count' => $postings['status_counts']['approved'],
                'active_companies_count' => Company::query()->approved()->count(),
                'suspended_companies_count' => Company::where('status', ApprovalStatus::Rejected)->count(),
                'canonical_job_roles_count' => JobRole::query()->canonical()->count(),
                'canonical_skills_count' => Skill::query()->canonical()->count(),
            ],
            'recent_unmapped_skills' => $this->recentTerms($skills),
            'recent_unmapped_job_roles' => $this->recentTerms($roles),
            'recent_companies' => Company::query()
                ->with(['users' => fn ($users) => $users->select('id', 'company_id', 'email')->orderBy('id')->limit(1)])
                ->withCount([
                    'jobPostings as published_postings_count' => fn (Builder $query) => $query
                        ->where('status', JobPostingStatus::Approved),
                ])
                ->latest()->orderByDesc('id')->limit(self::LIMIT)->get(),
            'recent_job_postings' => $postings['postings']->getCollection(),
        ];
    }

    private function pendingMappingCount(): int
    {
        // Count each posting once even when both its role and several skills are pending.
        return JobPosting::query()
            ->whereIn('status', [JobPostingStatus::Approved, JobPostingStatus::Closed])
            ->whereNotNull('approved_at')
            ->whereHas('company', fn (Builder $company) => $company->approved())
            ->where(fn (Builder $query) => $query
                ->whereHas('jobRole', fn (Builder $role) => $role->unmapped())
                ->orWhereHas('skills', fn (Builder $skill) => $skill->unmapped()))
            ->count();
    }

    private function recentTerms(Builder $terms): Collection
    {
        return $terms->with('requester.company')
            ->withCount([
                'jobPostings as postings_count' => fn (Builder $postings) => $postings
                    ->where('job_postings.status', '!=', JobPostingStatus::Draft),
            ])
            ->latest()->orderByDesc('id')->limit(self::LIMIT)->get();
    }
}
