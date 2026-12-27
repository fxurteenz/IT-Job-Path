<?php

namespace App\Actions\Admin\Skills;

use App\Actions\Analytics\RecalculateJobRoleStats;
use App\Enums\ApprovalStatus;
use App\Enums\JobPostingStatus;
use App\Models\JobPosting;
use App\Models\Skill;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Cache;

final class SkillSupport
{
    public static function loadCanonical(Skill $skill): Skill
    {
        return $skill
            ->refresh()
            ->load([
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
            ->loadCount([
                'jobPostings as postings_count' => fn (Builder $postings) => $postings
                    ->where('job_postings.status', '!=', JobPostingStatus::Draft),
            ]);
    }

    /**
     * @param  array<int, int>  $skillIds
     * @return array<int, int>
     */
    public static function affectedJobRoleIds(array $skillIds): array
    {
        if ($skillIds === []) {
            return [];
        }

        return JobPosting::query()
            ->whereIn('status', [JobPostingStatus::Approved, JobPostingStatus::Closed])
            ->whereNotNull('approved_at')
            ->whereExists(function (QueryBuilder $sub) use ($skillIds): void {
                $sub->selectRaw('1')
                    ->from('job_posting_skill')
                    ->whereColumn('job_posting_skill.job_posting_id', 'job_postings.id')
                    ->whereIn('job_posting_skill.skill_id', $skillIds);
            })
            ->distinct()
            ->pluck('job_role_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * @param  array<int, int>  $jobRoleIds
     */
    public static function dispatchStatsAndFlushCache(array $jobRoleIds = []): void
    {
        Cache::forget('public_overview');

        if ($jobRoleIds === []) {
            return;
        }

        $uniqueRoleIds = array_values(array_unique($jobRoleIds));

        defer(function () use ($uniqueRoleIds): void {
            $recalculator = app(RecalculateJobRoleStats::class);

            foreach ($uniqueRoleIds as $roleId) {
                $recalculator->execute($roleId);
            }
        });
    }
}
