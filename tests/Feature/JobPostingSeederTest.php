<?php

namespace Tests\Feature;

use App\Actions\Analytics\RecalculateJobRoleStats;
use App\Enums\JobPostingStatus;
use App\Models\JobPosting;
use App\Models\JobRole;
use App\Models\JobRoleMonthlyStat;
use App\Models\JobRoleSkillMonthlyStat;
use Database\Seeders\JobPostingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobPostingSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_posting_seeder_is_idempotent_and_populates_monthly_stats(): void
    {
        $this->seed(JobPostingSeeder::class);

        $firstPostingCount = JobPosting::query()->count();
        $firstRoleStatCount = JobRoleMonthlyStat::query()->count();
        $firstSkillStatCount = JobRoleSkillMonthlyStat::query()->count();

        $this->assertGreaterThanOrEqual(80, $firstPostingCount);
        $this->assertGreaterThan(0, $firstRoleStatCount);
        $this->assertGreaterThan(0, $firstSkillStatCount);

        // Re-running should not duplicate postings or stats.
        $this->seed(JobPostingSeeder::class);

        $this->assertSame($firstPostingCount, JobPosting::query()->count());
        $this->assertSame($firstRoleStatCount, JobRoleMonthlyStat::query()->count());
        $this->assertSame($firstSkillStatCount, JobRoleSkillMonthlyStat::query()->count());

        // Non-counted statuses must exist for workflow testing but not be counted in stats.
        $this->assertGreaterThan(0, JobPosting::query()->where('status', JobPostingStatus::Draft)->count());
        $this->assertGreaterThan(0, JobPosting::query()->where('status', JobPostingStatus::Pending)->count());
        $this->assertGreaterThan(0, JobPosting::query()->where('status', JobPostingStatus::Rejected)->count());

        $countedTotal = JobPosting::query()->countedInStats()->count();
        $statsTotal = (int) JobRoleMonthlyStat::query()->sum('posting_count');

        $this->assertSame($countedTotal, $statsTotal);
    }

    public function test_recalculate_job_role_stats_can_target_single_role(): void
    {
        $this->seed(JobPostingSeeder::class);

        $backendRole = JobRole::query()->where('slug', 'backend-developer')->firstOrFail();
        $expectedCount = JobPosting::query()
            ->countedInStats()
            ->where('job_role_id', $backendRole->id)
            ->count();

        JobRoleMonthlyStat::query()->where('job_role_id', $backendRole->id)->delete();
        JobRoleSkillMonthlyStat::query()->where('job_role_id', $backendRole->id)->delete();

        app(RecalculateJobRoleStats::class)->execute($backendRole->id);

        $recalculatedCount = (int) JobRoleMonthlyStat::query()
            ->where('job_role_id', $backendRole->id)
            ->sum('posting_count');

        $this->assertSame($expectedCount, $recalculatedCount);

        $skillStatsCount = JobRoleSkillMonthlyStat::query()
            ->where('job_role_id', $backendRole->id)
            ->count();
        $this->assertGreaterThan(0, $skillStatsCount);
    }
}
