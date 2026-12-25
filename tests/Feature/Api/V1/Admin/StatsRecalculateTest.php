<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Enums\ApprovalStatus;
use App\Enums\JobPostingStatus;
use App\Http\Middleware\RequireSpaSession;
use App\Http\Requests\V1\Admin\RejectReasonRequest;
use App\Models\Company;
use App\Models\JobPosting;
use App\Models\JobRole;
use App\Models\JobRoleMonthlyStat;
use App\Models\JobRoleSkillMonthlyStat;
use App\Models\Skill;
use App\Models\SkillCategory;
use App\Models\User;
use App\Support\ApiResponse;
use App\Support\SlugGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class StatsRecalculateTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/admin/stats/recalculate';

    protected function setUp(): void
    {
        parent::setUp();

        config(['sanctum.stateful' => ['localhost']]);
        $this->withHeader('Origin', 'http://localhost');
    }

    public function test_enforces_admin_authentication_role_and_spa_csrf_guards(): void
    {
        $this->postJson(self::URL)
            ->assertUnauthorized()
            ->assertJsonPath('code', 'UNAUTHENTICATED');

        $employer = User::factory()->employer()->create();
        $this->actingAs($employer)
            ->postJson(self::URL)
            ->assertForbidden()
            ->assertJsonPath('code', 'FORBIDDEN');

        $inactiveAdmin = User::factory()->admin()->create(['is_active' => false]);
        $this->actingAs($inactiveAdmin)
            ->postJson(self::URL)
            ->assertForbidden()
            ->assertJsonPath('code', 'FORBIDDEN');

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->withHeader('Origin', 'https://malicious.invalid')
            ->postJson(self::URL)
            ->assertStatus(419)
            ->assertJsonPath('code', 'CSRF_MISMATCH');
    }

    public function test_validates_job_role_id_must_be_active_canonical_role(): void
    {
        $admin = User::factory()->admin()->create();
        $canonical = JobRole::factory()->create(['status' => ApprovalStatus::Approved]);
        $keyword = JobRole::factory()->create([
            'job_role_category_id' => null,
            'canonical_id' => $canonical->id,
            'status' => ApprovalStatus::Approved,
        ]);
        $unmapped = JobRole::factory()->create([
            'job_role_category_id' => null,
            'canonical_id' => null,
            'status' => ApprovalStatus::Pending,
        ]);
        $deleted = JobRole::factory()->create(['status' => ApprovalStatus::Approved]);
        $deleted->delete();

        $this->actingAs($admin)
            ->postJson(self::URL, ['job_role_id' => 'abc'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonPath('errors.job_role_id.0', 'รหัสตำแหน่งงานต้องเป็นจำนวนเต็ม');

        foreach ([$keyword->id, $unmapped->id, $deleted->id, 999999] as $invalidId) {
            $this->actingAs($admin)
                ->postJson(self::URL, ['job_role_id' => $invalidId])
                ->assertUnprocessable()
                ->assertJsonPath('errors.job_role_id.0', 'ไม่พบตำแหน่งงานกลางที่ระบุ');
        }
    }

    public function test_recalculates_all_or_single_canonical_role_and_flushes_public_overview_cache(): void
    {
        $admin = User::factory()->admin()->create();
        $backend = JobRole::factory()->create(['name' => 'Backend Developer']);
        $frontend = JobRole::factory()->create(['name' => 'Frontend Developer']);
        $skill = Skill::factory()->create(['name' => 'TypeScript']);

        $p1 = JobPosting::factory()->approved()->create([
            'job_role_id' => $backend->id,
            'approved_at' => Carbon::parse('2026-11-10 10:00:00'),
        ]);
        $p1->skills()->attach($skill, ['required_level' => 3, 'is_required' => true]);

        $p2 = JobPosting::factory()->approved()->create([
            'job_role_id' => $frontend->id,
            'approved_at' => Carbon::parse('2026-11-12 10:00:00'),
        ]);
        $p2->skills()->attach($skill, ['required_level' => 4, 'is_required' => true]);

        Cache::put('public_overview', ['cached' => true], 300);

        // Single-role recalculation only populates backend stats and flushes public_overview cache.
        $this->actingAs($admin)
            ->postJson(self::URL, ['job_role_id' => $backend->id])
            ->assertOk()
            ->assertJsonPath('data.scope', 'single')
            ->assertJsonPath('data.job_role_id', $backend->id)
            ->assertJsonPath('message', 'คำนวณสถิติความต้องการทักษะใหม่เรียบร้อยแล้ว');

        $this->assertNull(Cache::get('public_overview'));
        $this->assertSame(1, (int) JobRoleMonthlyStat::query()->where('job_role_id', $backend->id)->sum('posting_count'));
        $this->assertSame(0, (int) JobRoleMonthlyStat::query()->where('job_role_id', $frontend->id)->sum('posting_count'));

        Cache::put('public_overview', ['cached' => true], 300);

        // Full recalculation populates all canonical roles and flushes cache.
        $this->actingAs($admin)
            ->postJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.scope', 'all')
            ->assertJsonPath('data.job_role_id', null)
            ->assertJsonPath('message', 'คำนวณสถิติความต้องการทักษะใหม่ทั้งหมดเรียบร้อยแล้ว');

        $this->assertNull(Cache::get('public_overview'));
        $this->assertSame(1, (int) JobRoleMonthlyStat::query()->where('job_role_id', $backend->id)->sum('posting_count'));
        $this->assertSame(1, (int) JobRoleMonthlyStat::query()->where('job_role_id', $frontend->id)->sum('posting_count'));
    }

    public function test_rolls_up_keyword_roles_and_deduplicates_synonym_skills_using_max_level(): void
    {
        $admin = User::factory()->admin()->create();
        $canonicalRole = JobRole::factory()->create(['name' => 'Backend Developer']);
        $keywordRole = JobRole::factory()->create([
            'job_role_category_id' => null,
            'canonical_id' => $canonicalRole->id,
            'name' => 'Node.js Backend Developer',
            'status' => ApprovalStatus::Approved,
        ]);

        $canonicalJs = Skill::factory()->create(['name' => 'JavaScript']);
        $keywordJs = Skill::factory()->create([
            'skill_category_id' => null,
            'canonical_id' => $canonicalJs->id,
            'name' => 'JS',
            'status' => ApprovalStatus::Approved,
        ]);

        // Single posting uses keyword role and attaches BOTH "JavaScript" (level 2) and "JS" (level 4).
        $posting = JobPosting::factory()->approved()->create([
            'job_role_id' => $keywordRole->id,
            'raw_job_role_name' => 'nodejs backend developer',
            'approved_at' => Carbon::parse('2026-12-05 09:00:00'),
        ]);
        $posting->skills()->attach([
            $canonicalJs->id => ['raw_skill_name' => 'JavaScript', 'required_level' => 2, 'is_required' => true],
            $keywordJs->id => ['raw_skill_name' => 'js', 'required_level' => 4, 'is_required' => false],
        ]);

        $this->actingAs($admin)
            ->postJson(self::URL, ['job_role_id' => $canonicalRole->id])
            ->assertOk();

        $this->assertSame(
            1,
            (int) JobRoleMonthlyStat::query()->where('job_role_id', $canonicalRole->id)->sum('posting_count'),
        );
        $this->assertSame(
            0,
            JobRoleMonthlyStat::query()->where('job_role_id', $keywordRole->id)->count(),
        );

        $skillStat = JobRoleSkillMonthlyStat::query()
            ->where('job_role_id', $canonicalRole->id)
            ->where('skill_id', $canonicalJs->id)
            ->sole();

        $this->assertSame(1, $skillStat->posting_count);
        $this->assertSame(0, $skillStat->level_2_count);
        $this->assertSame(1, $skillStat->level_4_count);
    }

    public function test_holds_back_postings_with_unmapped_terms_or_suspended_companies_until_resolved(): void
    {
        $admin = User::factory()->admin()->create();
        $role = JobRole::factory()->create(['name' => 'Backend Developer']);
        $mappedSkill = Skill::factory()->create(['name' => 'SQL']);
        $unmappedSkill = Skill::factory()->pending()->create([
            'skill_category_id' => null,
            'canonical_id' => null,
            'name' => 'Laravel 13',
        ]);

        // 1. Posting with 1 mapped skill + 1 unmapped pending skill -> held back completely.
        $pendingSkillPosting = JobPosting::factory()->approved()->create([
            'job_role_id' => $role->id,
            'approved_at' => Carbon::parse('2026-12-10 10:00:00'),
        ]);
        $pendingSkillPosting->skills()->attach([
            $mappedSkill->id => ['raw_skill_name' => null, 'required_level' => 3, 'is_required' => true],
            $unmappedSkill->id => ['raw_skill_name' => 'Laravel 13', 'required_level' => 3, 'is_required' => true],
        ]);

        // 2. Posting from a suspended (rejected) company -> excluded from both published() and countedInStats().
        $suspendedCompany = Company::factory()->create(['status' => ApprovalStatus::Rejected]);
        $suspendedPosting = JobPosting::factory()->for($suspendedCompany)->create([
            'job_role_id' => $role->id,
            'status' => JobPostingStatus::Closed,
            'approved_at' => Carbon::parse('2026-12-08 10:00:00'),
            'closed_at' => Carbon::parse('2026-12-09 10:00:00'),
        ]);
        $suspendedPosting->skills()->attach($mappedSkill, ['required_level' => 3, 'is_required' => true]);

        // 3. Posting with 0 skills -> excluded from stats.
        JobPosting::factory()->approved()->create([
            'job_role_id' => $role->id,
            'approved_at' => Carbon::parse('2026-12-11 10:00:00'),
        ]);

        $this->assertFalse(JobPosting::query()->published()->whereKey($suspendedPosting->id)->exists());

        $this->actingAs($admin)->postJson(self::URL)->assertOk();
        $this->assertSame(0, (int) JobRoleMonthlyStat::query()->where('job_role_id', $role->id)->sum('posting_count'));

        // Once Admin maps "Laravel 13" as a keyword of an approved canonical skill, the entire posting enters stats.
        $laravelCanonical = Skill::factory()->create(['name' => 'PHP & Laravel']);
        $unmappedSkill->update([
            'canonical_id' => $laravelCanonical->id,
            'status' => ApprovalStatus::Approved,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        $this->actingAs($admin)->postJson(self::URL)->assertOk();

        $this->assertSame(1, (int) JobRoleMonthlyStat::query()->where('job_role_id', $role->id)->sum('posting_count'));
        $this->assertSame(
            1,
            (int) JobRoleSkillMonthlyStat::query()
                ->where('job_role_id', $role->id)
                ->where('skill_id', $mappedSkill->id)
                ->sum('posting_count'),
        );
        $this->assertSame(
            1,
            (int) JobRoleSkillMonthlyStat::query()
                ->where('job_role_id', $role->id)
                ->where('skill_id', $laravelCanonical->id)
                ->sum('posting_count'),
        );
    }

    public function test_slug_generator_handles_ascii_collisions_trashed_records_and_thai_names(): void
    {
        $category = SkillCategory::factory()->create();

        $slug1 = SlugGenerator::generate(Skill::class, 'TypeScript', 'skill');
        $this->assertSame('typescript', $slug1);

        $first = Skill::factory()->for($category, 'category')->create([
            'name' => 'TypeScript',
            'slug' => $slug1,
        ]);

        // Updating the same record ignores its own slug.
        $this->assertSame(
            'typescript',
            SlugGenerator::generate(Skill::class, 'TypeScript', 'skill', $first->id),
        );

        // Soft-deleting the first record still reserves 'typescript' at the DB level, so next gets 'typescript-2'.
        $first->delete();
        $slug2 = SlugGenerator::generate(Skill::class, 'TypeScript', 'skill');
        $this->assertSame('typescript-2', $slug2);

        // Thai-only names fall back cleanly to `<prefix>-<ulid>`.
        $thaiSlug = SlugGenerator::generate(Skill::class, 'การบัญชีบริหารและภาษีอากร', 'skill');
        $this->assertMatchesRegularExpression('/^skill-[0-9a-z]{26}$/', $thaiSlug);
    }

    public function test_shared_reject_reason_request_returns_thai_validation_messages(): void
    {
        Route::middleware(['api', 'auth:sanctum', 'role:admin', RequireSpaSession::class])
            ->post('/api/v1/_test/reject-reason', fn (RejectReasonRequest $req) => ApiResponse::success($req->validated()));

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->postJson('/api/v1/_test/reject-reason', [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.rejection_reason.0', 'กรุณาระบุเหตุผล');

        $this->actingAs($admin)
            ->postJson('/api/v1/_test/reject-reason', ['rejection_reason' => str_repeat('ก', 1001)])
            ->assertUnprocessable()
            ->assertJsonPath('errors.rejection_reason.0', 'เหตุผลต้องมีความยาวไม่เกิน 1,000 ตัวอักษร');

        $this->actingAs($admin)
            ->postJson('/api/v1/_test/reject-reason', ['rejection_reason' => 'ข้อมูลสแปม'])
            ->assertOk()
            ->assertJsonPath('data.rejection_reason', 'ข้อมูลสแปม');
    }
}
