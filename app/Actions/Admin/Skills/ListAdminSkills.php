<?php

namespace App\Actions\Admin\Skills;

use App\Enums\ApprovalStatus;
use App\Enums\JobPostingStatus;
use App\Models\Skill;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Pagination\LengthAwarePaginator;

final class ListAdminSkills
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array{group: string, skills: LengthAwarePaginator, group_counts: array{canonical: int, unmapped: int}}
     */
    public function execute(array $filters): array
    {
        $group = (string) ($filters['group'] ?? 'canonical');
        $perPage = (int) ($filters['per_page'] ?? 15);
        $page = (int) ($filters['page'] ?? 1);
        $keyword = isset($filters['q']) ? trim((string) $filters['q']) : '';

        $groupCounts = [
            'canonical' => Skill::query()->canonical()->count(),
            'unmapped' => Skill::query()->unmapped()->count(),
        ];

        if ($group === 'unmapped') {
            $query = Skill::query()
                ->unmapped()
                ->with(['requester:id,name,company_id', 'requester.company:id,name'])
                ->withCount([
                    'jobPostings as postings_count' => fn (Builder $postings) => $postings
                        ->where('job_postings.status', '!=', JobPostingStatus::Draft),
                ]);

            if ($keyword !== '') {
                $query->whereLike('name', '%'.$keyword.'%');
            }

            $skills = $query
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate($perPage, page: $page)
                ->appends($filters);

            return [
                'group' => 'unmapped',
                'skills' => $skills,
                'group_counts' => $groupCounts,
            ];
        }

        $query = Skill::query()
            ->canonical()
            ->with([
                'category:id,name',
                'keywords' => fn ($keywords) => $keywords
                    ->where('status', ApprovalStatus::Approved)
                    ->withCount([
                        'jobPostings as postings_count' => fn (Builder $postings) => $postings
                            ->where('job_postings.status', '!=', JobPostingStatus::Draft),
                    ])
                    ->orderBy('name')
                    ->orderBy('id'),
            ])
            ->withCount([
                'jobPostings as postings_count' => fn (Builder $postings) => $postings
                    ->where('job_postings.status', '!=', JobPostingStatus::Draft),
            ]);

        if (isset($filters['category_id'])) {
            $query->where('skill_category_id', (int) $filters['category_id']);
        }

        if ($keyword !== '') {
            $term = '%'.$keyword.'%';

            $query->where(function (Builder $q) use ($term): void {
                $q->whereLike('skills.name', $term)
                    ->orWhereExists(function (QueryBuilder $sub) use ($term): void {
                        $sub->selectRaw('1')
                            ->from('skills as kw')
                            ->whereColumn('kw.canonical_id', 'skills.id')
                            ->whereNull('kw.deleted_at')
                            ->where('kw.status', ApprovalStatus::Approved->value)
                            ->where('kw.name', 'like', $term);
                    });
            });
        }

        $skills = $query
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage, page: $page)
            ->appends($filters);

        return [
            'group' => 'canonical',
            'skills' => $skills,
            'group_counts' => $groupCounts,
        ];
    }
}
