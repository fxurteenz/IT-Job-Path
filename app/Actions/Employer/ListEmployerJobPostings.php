<?php

namespace App\Actions\Employer;

use App\Enums\JobPostingStatus;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

final class ListEmployerJobPostings
{
    /** @return array{postings: LengthAwarePaginator, status_counts: array<string, int>} */
    public function execute(User $user, array $filters): array
    {
        $query = JobPosting::query()->where('company_id', $user->company_id);

        // ยอดบนแท็บต้องนับทั้งบริษัท ก่อนกรองรายการและแบ่งหน้า
        $counts = $this->statusCounts(clone $query);

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['q'])) {
            $query->whereLike('title', '%'.$filters['q'].'%');
        }

        $postings = $query
            ->with([
                'jobRole' => fn ($role) => $role->withTrashed()->with(['category', 'canonical.category']),
                'skills' => fn ($skills) => $skills->withTrashed()->with(['category', 'canonical.category']),
            ])
            ->latest('updated_at')
            ->latest('id')
            ->paginate((int) ($filters['per_page'] ?? 15), page: (int) ($filters['page'] ?? 1))
            ->appends($filters);

        $counted = JobPosting::countedInStats()->whereKey($postings->getCollection()->modelKeys())
            ->pluck('id')->flip();
        foreach ($postings as $posting) {
            $posting->is_counted_in_stats = $counted->has($posting->id);
        }

        return ['postings' => $postings, 'status_counts' => $counts];
    }

    private function statusCounts(Builder $query): array
    {
        $totals = $query->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')->toBase()->pluck('total', 'status');

        $counts = ['all' => (int) $totals->sum()];
        foreach (JobPostingStatus::cases() as $status) {
            if ($status === JobPostingStatus::Pending) {
                continue;
            }
            $counts[$status->value] = (int) $totals->get($status->value, 0);
        }

        return $counts;
    }
}
