<?php

namespace App\Actions\Public;

use App\Enums\ApprovalStatus;
use App\Enums\SkillLevel;
use App\Models\JobRole;
use App\Models\JobRoleMonthlyStat;
use App\Models\JobRoleSkillMonthlyStat;
use Illuminate\Database\Eloquent\Builder;

final class GetJobRoleSkillSummary
{
    /**
     * @return array{
     *     job_role: JobRole,
     *     period: string,
     *     total_postings: int,
     *     skills: array<int, array{
     *         skill_id: int,
     *         name: string,
     *         slug: string,
     *         category_name: string,
     *         posting_count: int,
     *         demand_percent: float,
     *         median_level: array{value: int, label: string}|null,
     *         level_distribution: object
     *     }>
     * }
     */
    public function execute(string $slug, string $period = 'all'): array
    {
        $jobRole = JobRole::query()
            ->canonical()
            ->where('slug', $slug)
            ->firstOrFail();

        $roleStatsQuery = JobRoleMonthlyStat::query()
            ->where('job_role_id', $jobRole->id);
        $this->applyPeriodFilter($roleStatsQuery, $period, 'period');

        $totalPostings = (int) $roleStatsQuery->sum('posting_count');

        $skillStatsQuery = JobRoleSkillMonthlyStat::query()
            ->from('job_role_skill_monthly_stats as stats')
            ->join('skills', 'skills.id', '=', 'stats.skill_id')
            ->join('skill_categories', 'skill_categories.id', '=', 'skills.skill_category_id')
            ->where('stats.job_role_id', $jobRole->id)
            ->where('skills.status', ApprovalStatus::Approved->value)
            ->whereNull('skills.canonical_id')
            ->whereNull('skills.deleted_at');

        $this->applyPeriodFilter($skillStatsQuery, $period, 'stats.period');

        $rows = $skillStatsQuery
            ->groupBy(
                'stats.skill_id',
                'skills.name',
                'skills.slug',
                'skill_categories.name',
            )
            ->select([
                'stats.skill_id',
                'skills.name as skill_name',
                'skills.slug as skill_slug',
                'skill_categories.name as category_name',
            ])
            ->selectRaw('SUM(stats.posting_count) as posting_count')
            ->selectRaw('SUM(stats.level_1_count) as level_1_count')
            ->selectRaw('SUM(stats.level_2_count) as level_2_count')
            ->selectRaw('SUM(stats.level_3_count) as level_3_count')
            ->selectRaw('SUM(stats.level_4_count) as level_4_count')
            ->selectRaw('SUM(stats.level_5_count) as level_5_count')
            ->orderByDesc('posting_count')
            ->orderBy('skills.name')
            ->get();

        $skills = $rows->map(function (object $row) use ($totalPostings): array {
            $postingCount = (int) $row->posting_count;
            $counts = [
                1 => (int) $row->level_1_count,
                2 => (int) $row->level_2_count,
                3 => (int) $row->level_3_count,
                4 => (int) $row->level_4_count,
                5 => (int) $row->level_5_count,
            ];

            return [
                'skill_id' => (int) $row->skill_id,
                'name' => (string) $row->skill_name,
                'slug' => (string) $row->skill_slug,
                'category_name' => (string) $row->category_name,
                'posting_count' => $postingCount,
                'demand_percent' => $totalPostings > 0
                    ? round(($postingCount / $totalPostings) * 100, 1)
                    : 0.0,
                'median_level' => $this->calculateLowerMedian($counts),
                'level_distribution' => (object) [
                    '1' => $counts[1],
                    '2' => $counts[2],
                    '3' => $counts[3],
                    '4' => $counts[4],
                    '5' => $counts[5],
                ],
            ];
        })->values()->all();

        return [
            'job_role' => $jobRole,
            'period' => $period,
            'total_postings' => $totalPostings,
            'skills' => $skills,
        ];
    }

    /**
     * @param  Builder<*>  $query
     */
    private function applyPeriodFilter(Builder $query, string $period, string $column): void
    {
        if ($period === 'all') {
            return;
        }

        $currentMonth = now()->startOfMonth();
        $months = match ($period) {
            '6m' => 6,
            '1y' => 12,
        };

        $query
            ->where($column, '>=', $currentMonth->copy()->subMonths($months)->toDateString())
            ->where($column, '<', $currentMonth->toDateString());
    }

    /**
     * @param  array<int, int>  $counts
     * @return array{value: int, label: string}|null
     */
    private function calculateLowerMedian(array $counts): ?array
    {
        $total = array_sum($counts);

        if ($total === 0) {
            return null;
        }

        $threshold = (int) ceil($total / 2);
        $cumulative = 0;

        foreach ($counts as $level => $count) {
            $cumulative += $count;

            if ($cumulative >= $threshold) {
                return SkillLevel::from($level)->toArray();
            }
        }

        return null;
    }
}
