<?php

namespace App\Actions\Admin;

use App\Enums\ApprovalStatus;
use App\Enums\JobPostingStatus;
use App\Models\JobPosting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

final class ListAdminJobPostings
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array{postings: LengthAwarePaginator, status_counts: array<string, int>}
     */
    public function execute(array $filters): array
    {
        $query = JobPosting::query()->where('job_postings.status', '!=', JobPostingStatus::Draft);
        $statusCounts = $this->statusCounts(clone $query);

        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('job_postings.status', $filters['status']);
        }

        if (isset($filters['company_id'])) {
            $query->where('job_postings.company_id', (int) $filters['company_id']);
        }

        if (isset($filters['job_role_id'])) {
            $roleId = (int) $filters['job_role_id'];

            $query->whereHas('jobRole', function (Builder $role) use ($roleId): void {
                $role->withTrashed()
                    ->where(fn (Builder $q) => $q->where('id', $roleId)->orWhere('canonical_id', $roleId));
            });
        }

        if (($filters['mapping'] ?? null) === 'counted') {
            $query->countedInStats();
        } elseif (($filters['mapping'] ?? null) === 'pending_mapping') {
            $query
                ->whereIn('job_postings.status', [JobPostingStatus::Approved, JobPostingStatus::Closed])
                ->whereNotNull('job_postings.approved_at')
                ->whereHas('company', fn (Builder $company) => $company->where('status', ApprovalStatus::Approved))
                ->where(function (Builder $pendingCheck): void {
                    $pendingCheck
                        ->whereHas('jobRole', fn (Builder $role) => $role->where('status', ApprovalStatus::Pending))
                        ->orWhereHas('skills', fn (Builder $skill) => $skill->where('skills.status', ApprovalStatus::Pending));
                });
        }

        if (isset($filters['q']) && trim((string) $filters['q']) !== '') {
            $term = '%'.trim((string) $filters['q']).'%';

            $query->where(function (Builder $q) use ($term): void {
                $q->whereLike('job_postings.title', $term)
                    ->orWhereHas('company', fn (Builder $company) => $company->whereLike('name', $term));
            });
        }

        $postings = $query
            ->with([
                'company:id,name,status',
                'jobRole' => fn ($role) => $role->withTrashed()->with(['canonical']),
                'skills' => fn ($skills) => $skills->withTrashed()->with(['canonical']),
            ])
            ->orderByRaw('COALESCE(job_postings.approved_at, job_postings.created_at) DESC')
            ->orderByDesc('job_postings.id')
            ->paginate((int) ($filters['per_page'] ?? 15), page: (int) ($filters['page'] ?? 1))
            ->appends($filters);

        $counted = JobPosting::query()
            ->countedInStats()
            ->whereKey($postings->getCollection()->modelKeys())
            ->pluck('id')
            ->flip();

        foreach ($postings as $posting) {
            $posting->is_counted_in_stats = $counted->has($posting->id);
        }

        return [
            'postings' => $postings,
            'status_counts' => $statusCounts,
        ];
    }

    /**
     * @param  Builder<JobPosting>  $query
     * @return array<string, int>
     */
    private function statusCounts(Builder $query): array
    {
        $totals = $query
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->toBase()
            ->pluck('total', 'status');

        $approved = (int) $totals->get(JobPostingStatus::Approved->value, 0);
        $closed = (int) $totals->get(JobPostingStatus::Closed->value, 0);
        $rejected = (int) $totals->get(JobPostingStatus::Rejected->value, 0);

        return [
            'all' => $approved + $closed + $rejected,
            'approved' => $approved,
            'closed' => $closed,
            'rejected' => $rejected,
        ];
    }
}
