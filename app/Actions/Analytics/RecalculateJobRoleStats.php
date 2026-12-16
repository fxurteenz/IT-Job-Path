<?php

namespace App\Actions\Analytics;

use App\Models\JobPosting;
use App\Models\JobRoleMonthlyStat;
use App\Models\JobRoleSkillMonthlyStat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RecalculateJobRoleStats
{
    /**
     * Recalculate monthly job role and skill demand statistics from counted job postings.
     */
    public function execute(?int $jobRoleId = null): void
    {
        $postingsQuery = JobPosting::query()
            ->countedInStats()
            ->select(['id', 'job_role_id', 'approved_at'])
            ->with(['skills:id']);

        if ($jobRoleId !== null) {
            $postingsQuery->where('job_role_id', $jobRoleId);
        }

        $roleBuckets = [];
        $skillBuckets = [];

        $postingsQuery->chunkById(500, function ($postings) use (&$roleBuckets, &$skillBuckets): void {
            foreach ($postings as $posting) {
                $period = Carbon::parse($posting->approved_at)->startOfMonth()->toDateString();
                $roleKey = "{$posting->job_role_id}|{$period}";

                if (! isset($roleBuckets[$roleKey])) {
                    $roleBuckets[$roleKey] = [
                        'job_role_id' => $posting->job_role_id,
                        'period' => $period,
                        'posting_count' => 0,
                    ];
                }

                $roleBuckets[$roleKey]['posting_count']++;

                foreach ($posting->skills as $skill) {
                    $level = (int) $skill->pivot->required_level;

                    if ($level < 1 || $level > 5) {
                        continue;
                    }

                    $skillKey = "{$posting->job_role_id}|{$skill->id}|{$period}";

                    if (! isset($skillBuckets[$skillKey])) {
                        $skillBuckets[$skillKey] = [
                            'job_role_id' => $posting->job_role_id,
                            'skill_id' => $skill->id,
                            'period' => $period,
                            'posting_count' => 0,
                            'level_1_count' => 0,
                            'level_2_count' => 0,
                            'level_3_count' => 0,
                            'level_4_count' => 0,
                            'level_5_count' => 0,
                        ];
                    }

                    $skillBuckets[$skillKey]['posting_count']++;
                    $skillBuckets[$skillKey]["level_{$level}_count"]++;
                }
            }
        });

        $now = now();

        DB::transaction(function () use ($jobRoleId, $roleBuckets, $skillBuckets, $now): void {
            if ($jobRoleId !== null) {
                JobRoleMonthlyStat::query()->where('job_role_id', $jobRoleId)->delete();
                JobRoleSkillMonthlyStat::query()->where('job_role_id', $jobRoleId)->delete();
            } else {
                JobRoleSkillMonthlyStat::query()->delete();
                JobRoleMonthlyStat::query()->delete();
            }

            if ($roleBuckets !== []) {
                $roleRows = array_map(
                    fn (array $row): array => [
                        ...$row,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    array_values($roleBuckets),
                );

                foreach (array_chunk($roleRows, 500) as $chunk) {
                    JobRoleMonthlyStat::query()->insert($chunk);
                }
            }

            if ($skillBuckets !== []) {
                $skillRows = array_map(
                    fn (array $row): array => [
                        ...$row,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    array_values($skillBuckets),
                );

                foreach (array_chunk($skillRows, 500) as $chunk) {
                    JobRoleSkillMonthlyStat::query()->insert($chunk);
                }
            }
        });
    }
}
