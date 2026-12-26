<?php

namespace App\Actions\Admin;

use App\Enums\ApprovalStatus;
use App\Enums\JobPostingStatus;
use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

final class ListCompanies
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array{companies: LengthAwarePaginator, status_counts: array<string, int>}
     */
    public function execute(array $filters): array
    {
        $baseQuery = Company::query();
        $statusCounts = $this->statusCounts(clone $baseQuery);

        if (isset($filters['status']) && $filters['status'] !== '') {
            $baseQuery->where('status', $filters['status']);
        }

        if (isset($filters['q']) && trim((string) $filters['q']) !== '') {
            $term = '%'.trim((string) $filters['q']).'%';

            $baseQuery->where(function (Builder $q) use ($term): void {
                $q->whereLike('name', $term)
                    ->orWhereLike('tax_id', $term)
                    ->orWhereHas('users', fn (Builder $users) => $users->whereLike('email', $term));
            });
        }

        $companies = $baseQuery
            ->with(['users' => fn ($users) => $users->orderBy('id')])
            ->withCount([
                'jobPostings as published_postings_count' => fn (Builder $postings) => $postings
                    ->where('status', JobPostingStatus::Approved),
                'jobPostings as total_postings_count' => fn (Builder $postings) => $postings
                    ->where('status', '!=', JobPostingStatus::Draft),
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate((int) ($filters['per_page'] ?? 15), page: (int) ($filters['page'] ?? 1))
            ->appends($filters);

        return [
            'companies' => $companies,
            'status_counts' => $statusCounts,
        ];
    }

    /**
     * @param  Builder<Company>  $query
     * @return array<string, int>
     */
    private function statusCounts(Builder $query): array
    {
        $totals = $query
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->toBase()
            ->pluck('total', 'status');

        $approved = (int) $totals->get(ApprovalStatus::Approved->value, 0);
        $rejected = (int) $totals->get(ApprovalStatus::Rejected->value, 0);

        return [
            'all' => (int) $totals->sum(),
            'approved' => $approved,
            'rejected' => $rejected,
        ];
    }
}
