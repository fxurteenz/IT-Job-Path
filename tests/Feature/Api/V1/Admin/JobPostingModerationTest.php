<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Actions\Analytics\RecalculateJobRoleStats;
use App\Enums\ApprovalStatus;
use App\Enums\JobPostingStatus;
use App\Models\Company;
use App\Models\JobPosting;
use App\Models\JobRole;
use App\Models\JobRoleCategory;
use App\Models\JobRoleMonthlyStat;
use App\Models\JobRoleSkillMonthlyStat;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class JobPostingModerationTest extends TestCase
{
    use RefreshDatabase;

    private const BASE_URL = '/api/v1/admin/job-postings';

    protected function setUp(): void
    {
        parent::setUp();

        config(['sanctum.stateful' => ['localhost']]);
        $this->withHeader('Origin', 'http://localhost');
    }

    public function test_enforces_admin_auth_role_and_spa_csrf_guards_on_job_posting_routes(): void
    {
        $posting = JobPosting::factory()->approved()->create();

        $this->getJson(self::BASE_URL)->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
        $this->getJson(self::BASE_URL.'/'.$posting->id)->assertUnauthorized();
        $this->postJson(self::BASE_URL.'/'.$posting->id.'/reject', ['rejection_reason' => 'สแปม'])
            ->assertUnauthorized();

        $employer = User::factory()->employer()->create();
        $this->actingAs($employer)->getJson(self::BASE_URL)->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
        $this->actingAs($employer)->getJson(self::BASE_URL.'/'.$posting->id)->assertForbidden();
        $this->actingAs($employer)
            ->postJson(self::BASE_URL.'/'.$posting->id.'/reject', ['rejection_reason' => 'สแปม'])
            ->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->withHeader('Origin', 'https://untrusted.invalid')
            ->postJson(self::BASE_URL.'/'.$posting->id.'/reject', ['rejection_reason' => 'สแปม'])
            ->assertStatus(419)
            ->assertJsonPath('code', 'CSRF_MISMATCH');
    }

    public function test_hides_employer_drafts_completely_from_list_detail_and_reject(): void
    {
        $admin = User::factory()->admin()->create();
        $draft = JobPosting::factory()->create(['status' => JobPostingStatus::Draft]);
        $approved = JobPosting::factory()->approved()->create();

        $this->actingAs($admin)
            ->getJson(self::BASE_URL)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $approved->id)
            ->assertJsonPath('meta.status_counts', [
                'all' => 1,
                'approved' => 1,
                'closed' => 0,
                'rejected' => 0,
            ]);

        $this->actingAs($admin)
            ->getJson(self::BASE_URL.'?status=draft')
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', 'สถานะประกาศงานที่ต้องการกรองไม่ถูกต้อง');

        $this->actingAs($admin)
            ->getJson(self::BASE_URL.'/'.$draft->id)
            ->assertNotFound()
            ->assertJsonPath('code', 'NOT_FOUND');

        $this->actingAs($admin)
            ->postJson(self::BASE_URL.'/'.$draft->id.'/reject', ['rejection_reason' => 'ไม่ควรเห็น'])
            ->assertNotFound()
            ->assertJsonPath('code', 'NOT_FOUND');
    }

    public function test_filters_by_status_company_canonical_role_mapping_and_search_query(): void
    {
        $admin = User::factory()->admin()->create();
        $companyA = Company::factory()->approved()->create(['name' => 'บริษัท อัลฟ่า เทค จำกัด']);
        $companyB = Company::factory()->approved()->create(['name' => 'บริษัท เบต้า คลาวด์ จำกัด']);

        $backendCanonical = JobRole::factory()->create(['name' => 'Backend Developer']);
        $backendKeyword = JobRole::factory()->create([
            'job_role_category_id' => null,
            'canonical_id' => $backendCanonical->id,
            'name' => 'Node.js Developer',
            'status' => ApprovalStatus::Approved,
        ]);
        $dataCanonical = JobRole::factory()->create(['name' => 'Data Analyst']);

        $sql = Skill::factory()->create(['name' => 'SQL']);
        $unmappedSkill = Skill::factory()->pending()->create([
            'skill_category_id' => null,
            'canonical_id' => null,
            'name' => 'Laravel 13',
        ]);

        // 1. Counted posting using a keyword job role under Backend Developer
        $countedPosting = JobPosting::factory()->for($companyA)->approved()->create([
            'job_role_id' => $backendKeyword->id,
            'raw_job_role_name' => 'Senior Node.js Dev',
            'title' => 'รับสมัคร Node.js Backend',
        ]);
        $countedPosting->skills()->attach($sql, ['raw_skill_name' => null, 'required_level' => 3, 'is_required' => true]);

        // 2. Pending-mapping posting (has 1 mapped skill + 1 unmapped skill)
        $pendingMappingPosting = JobPosting::factory()->for($companyB)->approved()->create([
            'job_role_id' => $dataCanonical->id,
            'title' => 'Data & Laravel Pipeline Engineer',
        ]);
        $pendingMappingPosting->skills()->attach([
            $sql->id => ['raw_skill_name' => null, 'required_level' => 3, 'is_required' => true],
            $unmappedSkill->id => ['raw_skill_name' => 'Laravel 13', 'required_level' => 3, 'is_required' => true],
        ]);

        // 3. Closed posting
        $closedPosting = JobPosting::factory()->for($companyA)->approved()->create([
            'job_role_id' => $dataCanonical->id,
            'status' => JobPostingStatus::Closed,
            'closed_at' => now(),
        ]);
        $closedPosting->skills()->attach($sql, ['raw_skill_name' => null, 'required_level' => 2, 'is_required' => true]);

        // Filter by canonical job_role_id includes postings attached via keyword child role!
        $this->actingAs($admin)
            ->getJson(self::BASE_URL.'?job_role_id='.$backendCanonical->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $countedPosting->id)
            ->assertJsonPath('data.0.job_role.display_name', 'Senior Node.js Dev')
            ->assertJsonPath('data.0.job_role.canonical_name', 'Backend Developer')
            ->assertJsonPath('data.0.job_role.is_mapped', true)
            ->assertJsonPath('data.0.is_counted_in_stats', true);

        // Filter by mapping=pending_mapping
        $this->actingAs($admin)
            ->getJson(self::BASE_URL.'?mapping=pending_mapping')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $pendingMappingPosting->id)
            ->assertJsonPath('data.0.unmapped_skills_count', 1)
            ->assertJsonPath('data.0.is_counted_in_stats', false);

        // Filter by mapping=counted
        $this->actingAs($admin)
            ->getJson(self::BASE_URL.'?mapping=counted')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        // Search q by company name + filter status=approved
        $this->actingAs($admin)
            ->getJson(self::BASE_URL.'?status=approved&q=เบต้า')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $pendingMappingPosting->id)
            ->assertJsonPath('meta.status_counts', [
                'all' => 3,
                'approved' => 2,
                'closed' => 1,
                'rejected' => 0,
            ]);
    }

    public function test_shows_full_posting_detail_with_raw_names_canonical_resolution_and_skill_levels(): void
    {
        $admin = User::factory()->admin()->create();
        $company = Company::factory()->approved()->create(['name' => 'บริษัท เทคคอร์ป จำกัด']);
        User::factory()->employer($company)->create(['email' => 'hr@techcorp.local']);

        $roleCategory = JobRoleCategory::factory()->create(['name' => 'เทคโนโลยีสารสนเทศและดิจิทัล']);
        $canonicalRole = JobRole::factory()->for($roleCategory, 'category')->create(['name' => 'Backend Developer']);
        $keywordRole = JobRole::factory()->create([
            'job_role_category_id' => null,
            'canonical_id' => $canonicalRole->id,
            'name' => 'Node.js Backend',
            'status' => ApprovalStatus::Approved,
        ]);

        $canonicalJs = Skill::factory()->create(['name' => 'JavaScript']);
        $keywordJs = Skill::factory()->create([
            'skill_category_id' => null,
            'canonical_id' => $canonicalJs->id,
            'name' => 'JS',
            'status' => ApprovalStatus::Approved,
        ]);
        $unmappedSkill = Skill::factory()->pending()->create([
            'skill_category_id' => null,
            'canonical_id' => null,
            'name' => 'Laravel 13',
        ]);

        $posting = JobPosting::factory()->for($company)->approved()->create([
            'job_role_id' => $keywordRole->id,
            'raw_job_role_name' => 'nodejs backend',
            'title' => 'Backend Engineer',
        ]);
        $posting->skills()->attach([
            $keywordJs->id => ['raw_skill_name' => 'js', 'required_level' => 3, 'is_required' => true],
            $unmappedSkill->id => ['raw_skill_name' => 'Laravel 13', 'required_level' => 4, 'is_required' => false],
        ]);

        $this->actingAs($admin)
            ->getJson(self::BASE_URL.'/'.$posting->id)
            ->assertOk()
            ->assertJsonPath('data.id', $posting->id)
            ->assertJsonPath('data.company.contact_email', 'hr@techcorp.local')
            ->assertJsonPath('data.job_role', [
                'id' => $keywordRole->id,
                'display_name' => 'nodejs backend',
                'canonical_id' => $canonicalRole->id,
                'canonical_name' => 'Backend Developer',
                'category_name' => 'เทคโนโลยีสารสนเทศและดิจิทัล',
                'is_mapped' => true,
            ])
            ->assertJsonPath('data.is_counted_in_stats', false)
            ->assertJsonCount(2, 'data.skills')
            ->assertJsonPath('data.skills.0.display_name', 'js')
            ->assertJsonPath('data.skills.0.canonical_id', $canonicalJs->id)
            ->assertJsonPath('data.skills.0.canonical_name', 'JavaScript')
            ->assertJsonPath('data.skills.0.is_mapped', true)
            ->assertJsonPath('data.skills.0.required_level.value', 3)
            ->assertJsonPath('data.skills.1.display_name', 'Laravel 13')
            ->assertJsonPath('data.skills.1.canonical_id', null)
            ->assertJsonPath('data.skills.1.is_mapped', false);
    }

    public function test_rejects_both_approved_and_closed_postings_removes_from_stats_and_flushes_cache(): void
    {
        $admin = User::factory()->admin()->create();
        $role = JobRole::factory()->create(['name' => 'Backend Developer']);
        $skill = Skill::factory()->create(['name' => 'SQL']);

        $approvedPosting = JobPosting::factory()->approved()->create([
            'job_role_id' => $role->id,
            'approved_at' => Carbon::parse('2026-12-10 10:00:00'),
        ]);
        $approvedPosting->skills()->attach($skill, ['required_level' => 3, 'is_required' => true]);

        $closedSpamPosting = JobPosting::factory()->create([
            'job_role_id' => $role->id,
            'status' => JobPostingStatus::Closed,
            'submitted_at' => Carbon::parse('2026-12-09 10:00:00'),
            'approved_at' => Carbon::parse('2026-12-09 10:00:00'),
            'closed_at' => Carbon::parse('2026-12-09 10:05:00'),
        ]);
        $closedSpamPosting->skills()->attach($skill, ['required_level' => 5, 'is_required' => true]);

        app(RecalculateJobRoleStats::class)->execute($role->id);
        $this->assertSame(2, (int) JobRoleMonthlyStat::query()->where('job_role_id', $role->id)->sum('posting_count'));

        // Missing rejection_reason -> 422
        $this->actingAs($admin)
            ->postJson(self::BASE_URL.'/'.$approvedPosting->id.'/reject', [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.rejection_reason.0', 'กรุณาระบุเหตุผล');

        Cache::put('public_overview', ['cached' => true], 300);

        // 1. Reject approved posting -> stats drop from 2 to 1 immediately via defer()
        $this->actingAs($admin)
            ->postJson(self::BASE_URL.'/'.$approvedPosting->id.'/reject', [
                'rejection_reason' => 'เนื้อหาไม่เกี่ยวข้องกับการรับสมัครงาน',
            ])
            ->assertOk()
            ->assertJsonPath('data.id', $approvedPosting->id)
            ->assertJsonPath('data.status.value', 'rejected')
            ->assertJsonPath('data.is_counted_in_stats', false)
            ->assertJsonPath('data.rejection_reason', 'เนื้อหาไม่เกี่ยวข้องกับการรับสมัครงาน')
            ->assertJsonPath('message', 'ถอดถอนประกาศงานและตัดออกจากสถิติเรียบร้อยแล้ว');

        $this->assertNull(Cache::get('public_overview'));
        $this->assertNull($approvedPosting->fresh()->approved_at);
        $this->assertSame($admin->id, $approvedPosting->fresh()->reviewed_by);
        $this->assertSame(1, (int) JobRoleMonthlyStat::query()->where('job_role_id', $role->id)->sum('posting_count'));

        // 2. Reject closed spam posting -> stats drop from 1 to 0 immediately!
        $this->actingAs($admin)
            ->postJson(self::BASE_URL.'/'.$closedSpamPosting->id.'/reject', [
                'rejection_reason' => 'โพสต์สแปมแล้วกดปิดรับสมัครหนีการตรวจสอบ',
            ])
            ->assertOk()
            ->assertJsonPath('data.status.value', 'rejected');

        $this->assertNull($closedSpamPosting->fresh()->approved_at);
        $this->assertSame(0, (int) JobRoleMonthlyStat::query()->where('job_role_id', $role->id)->sum('posting_count'));
        $this->assertSame(
            0,
            (int) JobRoleSkillMonthlyStat::query()->where('job_role_id', $role->id)->sum('posting_count'),
        );

        // 3. Rejecting an already rejected posting -> 409 CONFLICT
        $this->actingAs($admin)
            ->postJson(self::BASE_URL.'/'.$approvedPosting->id.'/reject', [
                'rejection_reason' => 'ถอดถอนซ้ำ',
            ])
            ->assertConflict()
            ->assertJsonPath('code', 'CONFLICT');
    }
}
