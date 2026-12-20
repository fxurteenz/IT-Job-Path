<?php

namespace Tests\Feature\Api\V1\Public;

use App\Enums\ApprovalStatus;
use App\Enums\SkillLevel;
use App\Models\JobRole;
use App\Models\JobRoleMonthlyStat;
use App\Models\JobRoleSkillMonthlyStat;
use App\Models\Skill;
use App\Models\SkillCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class JobRoleSkillSummaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::create(2026, 12, 20, 12, 0, 0));
    }

    public function test_returns_skill_summary_for_all_period_including_current_month_by_default(): void
    {
        $role = JobRole::factory()->create([
            'name' => 'Backend Developer',
            'slug' => 'backend-developer',
            'status' => ApprovalStatus::Approved,
        ]);

        $category = SkillCategory::factory()->create(['name' => 'ฐานข้อมูลและข้อมูล']);
        $sql = Skill::factory()->for($category, 'category')->create([
            'name' => 'SQL & Relational Database',
            'slug' => 'sql-relational-database',
            'status' => ApprovalStatus::Approved,
        ]);

        // 13 months ago (2025-11-01)
        $this->seedRoleStat($role, '2025-11-01', 2);
        $this->seedSkillStat($role, $sql, '2025-11-01', 2, [1 => 0, 2 => 1, 3 => 1, 4 => 0, 5 => 0]);

        // 6 months ago (2026-06-01)
        $this->seedRoleStat($role, '2026-06-01', 5);
        $this->seedSkillStat($role, $sql, '2026-06-01', 4, [1 => 0, 2 => 1, 3 => 2, 4 => 1, 5 => 0]);

        // Current month (2026-12-01)
        $this->seedRoleStat($role, '2026-12-01', 3);
        $this->seedSkillStat($role, $sql, '2026-12-01', 2, [1 => 0, 2 => 0, 3 => 1, 4 => 0, 5 => 1]);

        $response = $this->getJson('/api/v1/public/job-roles/backend-developer/skills')
            ->assertOk()
            ->assertJsonPath('data.job_role.id', $role->id)
            ->assertJsonPath('data.job_role.name', 'Backend Developer')
            ->assertJsonPath('data.job_role.slug', 'backend-developer')
            ->assertJsonPath('data.period', 'all')
            ->assertJsonPath('data.total_postings', 10)
            ->assertJsonCount(1, 'data.skills')
            ->assertJsonPath('data.skills.0.skill_id', $sql->id)
            ->assertJsonPath('data.skills.0.name', 'SQL & Relational Database')
            ->assertJsonPath('data.skills.0.slug', 'sql-relational-database')
            ->assertJsonPath('data.skills.0.category_name', 'ฐานข้อมูลและข้อมูล')
            ->assertJsonPath('data.skills.0.posting_count', 8)
            ->assertJsonPath('data.skills.0.demand_percent', 80)
            ->assertJsonPath('data.skills.0.median_level', SkillLevel::Intermediate->toArray())
            ->assertJsonPath('data.skills.0.level_distribution', [
                '1' => 0,
                '2' => 2,
                '3' => 4,
                '4' => 1,
                '5' => 1,
            ]);

        $raw = json_decode($response->getContent(), false);
        $distribution = $raw->data->skills[0]->level_distribution;
        $this->assertIsObject($distribution);
        $this->assertStringContainsString(
            '"level_distribution":{"1":0,"2":2,"3":4,"4":1,"5":1}',
            $response->getContent(),
        );
    }

    public function test_period_6m_and_1y_exclude_current_month(): void
    {
        $role = JobRole::factory()->create([
            'slug' => 'backend-developer',
            'status' => ApprovalStatus::Approved,
        ]);

        $skill = Skill::factory()->create([
            'name' => 'PHP',
            'slug' => 'php',
            'status' => ApprovalStatus::Approved,
        ]);

        // 2025-11-01 (13 months ago — excluded from 6m & 1y)
        $this->seedRoleStat($role, '2025-11-01', 10);
        $this->seedSkillStat($role, $skill, '2025-11-01', 5, [3 => 5]);

        // 2025-12-01 (12 months ago — included in 1y, excluded from 6m)
        $this->seedRoleStat($role, '2025-12-01', 4);
        $this->seedSkillStat($role, $skill, '2025-12-01', 2, [2 => 2]);

        // 2026-05-01 (7 months ago — included in 1y, excluded from 6m)
        $this->seedRoleStat($role, '2026-05-01', 6);
        $this->seedSkillStat($role, $skill, '2026-05-01', 3, [4 => 3]);

        // 2026-06-01 (6 months ago — included in 6m & 1y)
        $this->seedRoleStat($role, '2026-06-01', 5);
        $this->seedSkillStat($role, $skill, '2026-06-01', 4, [3 => 4]);

        // 2026-11-01 (1 month ago — included in 6m & 1y)
        $this->seedRoleStat($role, '2026-11-01', 3);
        $this->seedSkillStat($role, $skill, '2026-11-01', 2, [3 => 2]);

        // 2026-12-01 (current month — excluded from 6m & 1y)
        $this->seedRoleStat($role, '2026-12-01', 100);
        $this->seedSkillStat($role, $skill, '2026-12-01', 100, [5 => 100]);

        // 6m: 2026-06..2026-11 => total_postings = 5 + 3 = 8, skill = 4 + 2 = 6 (75.0%)
        $this->getJson('/api/v1/public/job-roles/backend-developer/skills?period=6m')
            ->assertOk()
            ->assertJsonPath('data.period', '6m')
            ->assertJsonPath('data.total_postings', 8)
            ->assertJsonPath('data.skills.0.posting_count', 6)
            ->assertJsonPath('data.skills.0.demand_percent', 75);

        // 1y: 2025-12..2026-11 => total_postings = 4 + 6 + 5 + 3 = 18, skill = 2 + 3 + 4 + 2 = 11 (61.1%)
        $this->getJson('/api/v1/public/job-roles/backend-developer/skills?period=1y')
            ->assertOk()
            ->assertJsonPath('data.period', '1y')
            ->assertJsonPath('data.total_postings', 18)
            ->assertJsonPath('data.skills.0.posting_count', 11)
            ->assertJsonPath('data.skills.0.demand_percent', 61.1);
    }

    public function test_returns_empty_summary_when_job_role_has_no_stats_in_period(): void
    {
        $role = JobRole::factory()->create([
            'slug' => 'new-role',
            'status' => ApprovalStatus::Approved,
        ]);

        // Only has data in current month, so 6m should return empty stats with 200 OK.
        $this->seedRoleStat($role, '2026-12-01', 5);

        $this->getJson('/api/v1/public/job-roles/new-role/skills?period=6m')
            ->assertOk()
            ->assertJsonPath('data.job_role.id', $role->id)
            ->assertJsonPath('data.period', '6m')
            ->assertJsonPath('data.total_postings', 0)
            ->assertJsonPath('data.skills', []);
    }

    public function test_returns_404_for_missing_pending_rejected_or_deleted_job_role(): void
    {
        JobRole::factory()->create(['slug' => 'pending-role', 'status' => ApprovalStatus::Pending]);
        JobRole::factory()->create(['slug' => 'rejected-role', 'status' => ApprovalStatus::Rejected]);
        $deleted = JobRole::factory()->create(['slug' => 'deleted-role', 'status' => ApprovalStatus::Approved]);
        $deleted->delete();

        foreach (['unknown-role', 'pending-role', 'rejected-role', 'deleted-role'] as $slug) {
            $this->getJson("/api/v1/public/job-roles/{$slug}/skills")
                ->assertNotFound()
                ->assertJsonPath('code', 'NOT_FOUND');
        }
    }

    public function test_returns_422_with_thai_message_for_invalid_period(): void
    {
        JobRole::factory()->create(['slug' => 'backend-developer', 'status' => ApprovalStatus::Approved]);

        $this->getJson('/api/v1/public/job-roles/backend-developer/skills?period=2y')
            ->assertUnprocessable()
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonPath('errors.period.0', 'ช่วงเวลาต้องเป็น 6m, 1y หรือ all เท่านั้น');

        $this->getJson('/api/v1/public/job-roles/backend-developer/skills?period[]=6m')
            ->assertUnprocessable()
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonPath('errors.period.0', 'ช่วงเวลาต้องเป็นข้อความ');
    }

    public function test_excludes_unapproved_and_soft_deleted_skills(): void
    {
        $role = JobRole::factory()->create(['slug' => 'backend-developer', 'status' => ApprovalStatus::Approved]);
        $approved = Skill::factory()->create(['name' => 'Docker', 'status' => ApprovalStatus::Approved]);
        $pending = Skill::factory()->create(['name' => 'Pending Skill', 'status' => ApprovalStatus::Pending]);
        $rejected = Skill::factory()->create(['name' => 'Rejected Skill', 'status' => ApprovalStatus::Rejected]);
        $deleted = Skill::factory()->create(['name' => 'Deleted Skill', 'status' => ApprovalStatus::Approved]);
        $deleted->delete();

        $this->seedRoleStat($role, '2026-11-01', 10);
        $this->seedSkillStat($role, $approved, '2026-11-01', 5, [3 => 5]);
        $this->seedSkillStat($role, $pending, '2026-11-01', 8, [3 => 8]);
        $this->seedSkillStat($role, $rejected, '2026-11-01', 7, [3 => 7]);
        $this->seedSkillStat($role, $deleted, '2026-11-01', 6, [3 => 6]);

        $this->getJson('/api/v1/public/job-roles/backend-developer/skills?period=all')
            ->assertOk()
            ->assertJsonCount(1, 'data.skills')
            ->assertJsonPath('data.skills.0.skill_id', $approved->id);
    }

    public function test_sorts_by_posting_count_desc_then_name_asc_and_uses_lower_median(): void
    {
        $role = JobRole::factory()->create(['slug' => 'backend-developer', 'status' => ApprovalStatus::Approved]);
        $zebra = Skill::factory()->create(['name' => 'Zebra', 'status' => ApprovalStatus::Approved]);
        $alpha = Skill::factory()->create(['name' => 'Alpha', 'status' => ApprovalStatus::Approved]);
        $top = Skill::factory()->create(['name' => 'Top', 'status' => ApprovalStatus::Approved]);

        $this->seedRoleStat($role, '2026-11-01', 10);
        // Tie at posting_count = 4 between Zebra and Alpha -> Alpha must come before Zebra
        $this->seedSkillStat($role, $zebra, '2026-11-01', 4, [2 => 2, 3 => 2]); // Even split => lower median = 2
        $this->seedSkillStat($role, $alpha, '2026-11-01', 4, [1 => 1, 4 => 1, 5 => 2]); // total=4, ceil=2 => level 4
        $this->seedSkillStat($role, $top, '2026-11-01', 7, [3 => 7]);

        $response = $this->getJson('/api/v1/public/job-roles/backend-developer/skills?period=6m')
            ->assertOk();

        $this->assertSame(['Top', 'Alpha', 'Zebra'], array_column($response->json('data.skills'), 'name'));
        $response->assertJsonPath('data.skills.2.median_level', SkillLevel::Basic->toArray());
        $response->assertJsonPath('data.skills.1.median_level', SkillLevel::Advanced->toArray());
    }

    private function seedRoleStat(JobRole $role, string $period, int $postingCount): void
    {
        JobRoleMonthlyStat::query()->create([
            'job_role_id' => $role->id,
            'period' => $period,
            'posting_count' => $postingCount,
        ]);
    }

    /**
     * @param  array<int, int>  $levels
     */
    private function seedSkillStat(
        JobRole $role,
        Skill $skill,
        string $period,
        int $postingCount,
        array $levels,
    ): void {
        JobRoleSkillMonthlyStat::query()->create([
            'job_role_id' => $role->id,
            'skill_id' => $skill->id,
            'period' => $period,
            'posting_count' => $postingCount,
            'level_1_count' => $levels[1] ?? 0,
            'level_2_count' => $levels[2] ?? 0,
            'level_3_count' => $levels[3] ?? 0,
            'level_4_count' => $levels[4] ?? 0,
            'level_5_count' => $levels[5] ?? 0,
        ]);
    }
}
