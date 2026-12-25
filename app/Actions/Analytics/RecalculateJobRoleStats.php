<?php

namespace App\Actions\Analytics;

use App\Models\JobPosting;
use App\Models\JobRole;
use App\Models\JobRoleMonthlyStat;
use App\Models\JobRoleSkillMonthlyStat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RecalculateJobRoleStats
{
    /**
     * Recalculate monthly job role and skill demand statistics from counted job postings,
     * rolling mapped keyword roles and skills into their canonical master IDs.
     */
    public function execute(?int $jobRoleId = null): void
    {
        $canonicalRoleId = null;
        $roleFamilyIds = [];

        if ($jobRoleId !== null) {
            $targetRole = JobRole::withTrashed()
                ->select(['id', 'canonical_id'])
                ->find($jobRoleId);

            $canonicalRoleId = $targetRole !== null
                ? (int) ($targetRole->canonical_id ?? $targetRole->id)
                : $jobRoleId;

            $roleFamilyIds = JobRole::withTrashed()
                ->where('id', $canonicalRoleId)
                ->orWhere('canonical_id', $canonicalRoleId)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            if ($roleFamilyIds === []) {
                $roleFamilyIds = [$canonicalRoleId];
            }
        }

        $postingsQuery = JobPosting::query()
            ->countedInStats()
            ->select(['id', 'job_role_id', 'approved_at'])
            ->with([
                'jobRole:id,canonical_id',
                'skills:id,canonical_id',
            ]);

        if ($canonicalRoleId !== null) {
            $postingsQuery->whereIn('job_role_id', $roleFamilyIds);
        }

        $roleBuckets = [];
        $skillBuckets = [];

        $postingsQuery->chunkById(500, function ($postings) use (&$roleBuckets, &$skillBuckets): void {
            foreach ($postings as $posting) {
                $effectiveRoleId = (int) ($posting->jobRole?->canonical_id ?? $posting->job_role_id);
                $period = Carbon::parse($posting->approved_at)->startOfMonth()->toDateString();
                $roleKey = "{$effectiveRoleId}|{$period}";

                if (! isset($roleBuckets[$roleKey])) {
                    $roleBuckets[$roleKey] = [
                        'job_role_id' => $effectiveRoleId,
                        'period' => $period,
                        'posting_count' => 0,
                    ];
                }

                $roleBuckets[$roleKey]['posting_count']++;

                // Deduplicate synonyms belonging to the same canonical skill within one posting using max(required_level).
                $postingSkillLevels = [];

                foreach ($posting->skills as $skill) {
                    $level = (int) $skill->pivot->required_level;

                    if ($level < 1 || $level > 5) {
                        continue;
                    }

                    $effectiveSkillId = (int) ($skill->canonical_id ?? $skill->id);

                    if (! isset($postingSkillLevels[$effectiveSkillId]) || $level > $postingSkillLevels[$effectiveSkillId]) {
                        $postingSkillLevels[$effectiveSkillId] = $level;
                    }
                }

                foreach ($postingSkillLevels as $effectiveSkillId => $level) {
                    $skillKey = "{$effectiveRoleId}|{$effectiveSkillId}|{$period}";

                    if (! isset($skillBuckets[$skillKey])) {
                        $skillBuckets[$skillKey] = [
                            'job_role_id' => $effectiveRoleId,
                            'skill_id' => $effectiveSkillId,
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

        DB::transaction(function () use ($canonicalRoleId, $roleFamilyIds, $roleBuckets, $skillBuckets, $now): void {
            if ($canonicalRoleId !== null) {
                JobRoleMonthlyStat::query()->whereIn('job_role_id', $roleFamilyIds)->delete();
                JobRoleSkillMonthlyStat::query()->whereIn('job_role_id', $roleFamilyIds)->delete();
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
