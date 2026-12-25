<?php

namespace Tests\Feature;

use App\Actions\Analytics\RecalculateJobRoleStats;
use App\Enums\ApprovalStatus;
use App\Enums\JobPostingStatus;
use App\Models\Company;
use App\Models\JobPosting;
use App\Models\JobRole;
use App\Models\JobRoleMonthlyStat;
use App\Models\JobRoleSkillMonthlyStat;
use App\Models\Skill;
use Database\Seeders\JobPostingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobPostingSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_database_seeder_is_idempotent_and_populates_postings_and_monthly_stats(): void
    {
        $this->seed();

        $firstPostingCount = JobPosting::query()->count();
        $firstRoleStatCount = JobRoleMonthlyStat::query()->count();
        $firstSkillStatCount = JobRoleSkillMonthlyStat::query()->count();

        $this->assertGreaterThanOrEqual(80, $firstPostingCount);
        $this->assertGreaterThan(0, $firstRoleStatCount);
        $this->assertGreaterThan(0, $firstSkillStatCount);

        // Re-running default seeder should not duplicate postings or stats.
        $this->seed();

        $this->assertSame($firstPostingCount, JobPosting::query()->count());
        $this->assertSame($firstRoleStatCount, JobRoleMonthlyStat::query()->count());
        $this->assertSame($firstSkillStatCount, JobRoleSkillMonthlyStat::query()->count());

        // All seeded companies are active (Approved), and sample keywords + unmapped terms exist.
        $this->assertSame(0, Company::query()->where('status', '!=', ApprovalStatus::Approved)->count());
        $this->assertGreaterThan(0, Skill::query()->mappedKeyword()->count());
        $this->assertGreaterThan(0, Skill::query()->unmapped()->count());
        $this->assertGreaterThan(0, JobRole::query()->mappedKeyword()->count());
        $this->assertGreaterThan(0, JobRole::query()->unmapped()->count());

        // Non-counted postings (draft, rejected, and published posting with unmapped skill) must exist but not be counted in stats.
        $this->assertGreaterThan(0, JobPosting::query()->where('status', JobPostingStatus::Draft)->count());
        $this->assertSame(0, JobPosting::query()->where('status', JobPostingStatus::Pending)->count());
        $this->assertGreaterThan(0, JobPosting::query()->where('status', JobPostingStatus::Rejected)->count());

        $unmappedPublishedPosting = JobPosting::query()
            ->where('title', 'Backend Developer (Laravel 13 Stack)')
            ->firstOrFail();
        $this->assertTrue(JobPosting::query()->published()->whereKey($unmappedPublishedPosting->id)->exists());
        $this->assertFalse(JobPosting::query()->countedInStats()->whereKey($unmappedPublishedPosting->id)->exists());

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
