<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Actions\Analytics\RecalculateJobRoleStats;
use App\Enums\ApprovalStatus;
use App\Enums\JobPostingStatus;
use App\Models\Company;
use App\Models\JobPosting;
use App\Models\JobRole;
use App\Models\JobRoleMonthlyStat;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CompanyModerationTest extends TestCase
{
    use RefreshDatabase;

    private const BASE_URL = '/api/v1/admin/companies';

    protected function setUp(): void
    {
        parent::setUp();

        config(['sanctum.stateful' => ['localhost']]);
        $this->withHeader('Origin', 'http://localhost');
    }

    public function test_enforces_admin_auth_role_and_spa_csrf_guards_on_company_routes(): void
    {
        $company = Company::factory()->approved()->create();

        $this->getJson(self::BASE_URL)->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
        $this->getJson(self::BASE_URL.'/'.$company->id)->assertUnauthorized();
        $this->postJson(self::BASE_URL.'/'.$company->id.'/suspend', ['rejection_reason' => 'สแปม'])
            ->assertUnauthorized();
        $this->postJson(self::BASE_URL.'/'.$company->id.'/restore')->assertUnauthorized();

        $employer = User::factory()->employer()->create();
        $this->actingAs($employer)->getJson(self::BASE_URL)->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
        $this->actingAs($employer)->getJson(self::BASE_URL.'/'.$company->id)->assertForbidden();
        $this->actingAs($employer)
            ->postJson(self::BASE_URL.'/'.$company->id.'/suspend', ['rejection_reason' => 'สแปม'])
            ->assertForbidden();
        $this->actingAs($employer)->postJson(self::BASE_URL.'/'.$company->id.'/restore')->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->withHeader('Origin', 'https://untrusted.invalid')
            ->postJson(self::BASE_URL.'/'.$company->id.'/suspend', ['rejection_reason' => 'สแปม'])
            ->assertStatus(419)
            ->assertJsonPath('code', 'CSRF_MISMATCH');

        $this->actingAs($admin)
            ->withHeader('Origin', 'https://untrusted.invalid')
            ->postJson(self::BASE_URL.'/'.$company->id.'/restore')
            ->assertStatus(419)
            ->assertJsonPath('code', 'CSRF_MISMATCH');
    }

    public function test_lists_companies_with_status_counts_search_filters_and_excludes_drafts_from_counts(): void
    {
        $admin = User::factory()->admin()->create();

        $activeCompany = Company::factory()->approved()->create([
            'name' => 'บริษัท เทคคอร์ป จำกัด',
            'tax_id' => '0105560000123',
        ]);
        User::factory()->employer($activeCompany)->create([
            'name' => 'สมชาย ฝ่ายบุคคล',
            'email' => 'hr@techcorp.local',
        ]);

        // 2 approved, 1 closed, 1 draft (draft must NOT be included in total_postings_count)
        JobPosting::factory()->count(2)->for($activeCompany)->approved()->create();
        JobPosting::factory()->for($activeCompany)->approved()->create(['status' => JobPostingStatus::Closed]);
        JobPosting::factory()->for($activeCompany)->create(['status' => JobPostingStatus::Draft]);

        $suspendedCompany = Company::factory()->create([
            'name' => 'บริษัท สแปมเมอร์ จำกัด',
            'tax_id' => '0999999999999',
            'status' => ApprovalStatus::Rejected,
            'rejection_reason' => 'บัญชีสแปม',
        ]);
        User::factory()->employer($suspendedCompany)->create([
            'email' => 'spam@fake.local',
        ]);

        // Invalid status filter (e.g. pending) returns 422
        $this->actingAs($admin)
            ->getJson(self::BASE_URL.'?status=pending')
            ->assertUnprocessable()
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonPath('errors.status.0', 'สถานะบริษัทที่ต้องการกรองไม่ถูกต้อง');

        // Filter by status=approved + search by contact email -> status_counts still reflects whole system
        $this->actingAs($admin)
            ->getJson(self::BASE_URL.'?status=approved&q=hr@techcorp.local')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $activeCompany->id)
            ->assertJsonPath('data.0.contact_name', 'สมชาย ฝ่ายบุคคล')
            ->assertJsonPath('data.0.contact_email', 'hr@techcorp.local')
            ->assertJsonPath('data.0.published_postings_count', 2)
            ->assertJsonPath('data.0.total_postings_count', 3)
            ->assertJsonPath('meta.status_counts', [
                'all' => 2,
                'approved' => 1,
                'rejected' => 1,
            ]);

        // Search by tax_id
        $this->actingAs($admin)
            ->getJson(self::BASE_URL.'?q=0999999')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $suspendedCompany->id);
    }

    public function test_shows_company_detail_with_postings_summary_and_404_when_missing(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'แอดมินส่วนกลาง']);
        $company = Company::factory()->approved()->create([
            'name' => 'บริษัท สยาม ฟินเทค จำกัด',
            'tax_id' => '0105562000456',
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);
        $contact = User::factory()->employer($company)->create([
            'name' => 'ทีมสรรหา สยามฟินเทค',
            'email' => 'talent@siamfintech.local',
        ]);

        JobPosting::factory()->count(2)->for($company)->approved()->create();
        JobPosting::factory()->for($company)->approved()->create(['status' => JobPostingStatus::Closed]);
        JobPosting::factory()->for($company)->create(['status' => JobPostingStatus::Rejected]);
        JobPosting::factory()->for($company)->create(['status' => JobPostingStatus::Draft]);

        $this->actingAs($admin)
            ->getJson(self::BASE_URL.'/'.$company->id)
            ->assertOk()
            ->assertJsonPath('data.id', $company->id)
            ->assertJsonPath('data.tax_id', '0105562000456')
            ->assertJsonPath('data.contact_user', [
                'id' => $contact->id,
                'name' => 'ทีมสรรหา สยามฟินเทค',
                'email' => 'talent@siamfintech.local',
            ])
            ->assertJsonPath('data.reviewed_by_name', 'แอดมินส่วนกลาง')
            ->assertJsonPath('data.postings_summary', [
                'published_postings_count' => 2,
                'closed_postings_count' => 1,
                'rejected_postings_count' => 1,
            ]);

        $this->actingAs($admin)
            ->getJson(self::BASE_URL.'/999999')
            ->assertNotFound()
            ->assertJsonPath('code', 'NOT_FOUND');
    }

    public function test_suspending_and_restoring_company_cascades_postings_updates_stats_and_flushes_cache(): void
    {
        $admin = User::factory()->admin()->create();
        $company = Company::factory()->approved()->create();
        $roleA = JobRole::factory()->create(['name' => 'Backend Developer']);
        $roleB = JobRole::factory()->create(['name' => 'Data Analyst']);
        $skill = Skill::factory()->create(['name' => 'SQL']);

        $approvedOnA = JobPosting::factory()->for($company)->approved()->create([
            'job_role_id' => $roleA->id,
            'approved_at' => Carbon::parse('2026-12-10 10:00:00'),
        ]);
        $approvedOnA->skills()->attach($skill, ['required_level' => 3, 'is_required' => true]);

        $closedOnA = JobPosting::factory()->for($company)->create([
            'job_role_id' => $roleA->id,
            'status' => JobPostingStatus::Closed,
            'submitted_at' => Carbon::parse('2026-12-01 09:00:00'),
            'approved_at' => Carbon::parse('2026-12-01 10:00:00'),
            'closed_at' => Carbon::parse('2026-12-05 18:00:00'),
        ]);
        $closedOnA->skills()->attach($skill, ['required_level' => 4, 'is_required' => true]);

        $approvedOnB = JobPosting::factory()->for($company)->approved()->create([
            'job_role_id' => $roleB->id,
            'approved_at' => Carbon::parse('2026-12-11 10:00:00'),
        ]);
        $approvedOnB->skills()->attach($skill, ['required_level' => 3, 'is_required' => true]);

        $draftOnA = JobPosting::factory()->for($company)->create([
            'job_role_id' => $roleA->id,
            'status' => JobPostingStatus::Draft,
        ]);

        // Initial stats: Role A = 2 (1 approved + 1 closed), Role B = 1.
        app(RecalculateJobRoleStats::class)->execute();
        $this->assertSame(2, (int) JobRoleMonthlyStat::query()->where('job_role_id', $roleA->id)->sum('posting_count'));
        $this->assertSame(1, (int) JobRoleMonthlyStat::query()->where('job_role_id', $roleB->id)->sum('posting_count'));

        // Missing rejection_reason -> 422
        $this->actingAs($admin)
            ->postJson(self::BASE_URL.'/'.$company->id.'/suspend', [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.rejection_reason.0', 'กรุณาระบุเหตุผล');

        // Restoring an already approved company -> 409
        $this->actingAs($admin)
            ->postJson(self::BASE_URL.'/'.$company->id.'/restore')
            ->assertConflict()
            ->assertJsonPath('code', 'CONFLICT');

        Cache::put('public_overview', ['cached' => true], 300);

        // Suspend company -> unpublishes 2 active postings and removes ALL company postings (incl. closed) from stats.
        $this->actingAs($admin)
            ->postJson(self::BASE_URL.'/'.$company->id.'/suspend', [
                'rejection_reason' => 'ตรวจพบการลงประกาศสแปมซ้ำซ้อน',
            ])
            ->assertOk()
            ->assertJsonPath('data.company.id', $company->id)
            ->assertJsonPath('data.company.status.value', 'rejected')
            ->assertJsonPath('data.company.rejection_reason', 'ตรวจพบการลงประกาศสแปมซ้ำซ้อน')
            ->assertJsonPath('data.unpublished_postings_count', 2)
            ->assertJsonPath('message', 'ระงับการใช้งานบริษัทและถอดถอนประกาศงานที่เผยแพร่อยู่ 2 รายการเรียบร้อยแล้ว');

        $this->assertNull(Cache::get('public_overview'));
        $this->assertSame(JobPostingStatus::Rejected, $approvedOnA->fresh()->status);
        $this->assertNull($approvedOnA->fresh()->approved_at);
        $this->assertSame(
            'บริษัทถูกระงับการใช้งาน: ตรวจพบการลงประกาศสแปมซ้ำซ้อน',
            $approvedOnA->fresh()->rejection_reason,
        );
        $this->assertSame(JobPostingStatus::Closed, $closedOnA->fresh()->status);
        $this->assertNotNull($closedOnA->fresh()->approved_at);
        $this->assertSame(JobPostingStatus::Draft, $draftOnA->fresh()->status);

        $this->assertSame(0, (int) JobRoleMonthlyStat::query()->where('job_role_id', $roleA->id)->sum('posting_count'));
        $this->assertSame(0, (int) JobRoleMonthlyStat::query()->where('job_role_id', $roleB->id)->sum('posting_count'));

        // Suspending again -> 409
        $this->actingAs($admin)
            ->postJson(self::BASE_URL.'/'.$company->id.'/suspend', ['rejection_reason' => 'ซ้ำ'])
            ->assertConflict()
            ->assertJsonPath('code', 'CONFLICT');

        Cache::put('public_overview', ['cached' => true], 300);

        // Restore company -> historical closed posting counts again (1 on Role A), unpublished ones stay rejected.
        $this->actingAs($admin)
            ->postJson(self::BASE_URL.'/'.$company->id.'/restore')
            ->assertOk()
            ->assertJsonPath('data.id', $company->id)
            ->assertJsonPath('data.status.value', 'approved')
            ->assertJsonPath('data.rejection_reason', null)
            ->assertJsonPath('message', 'ปลดระงับการใช้งานบริษัทเรียบร้อยแล้ว');

        $this->assertNull(Cache::get('public_overview'));
        $this->assertSame(1, (int) JobRoleMonthlyStat::query()->where('job_role_id', $roleA->id)->sum('posting_count'));
        $this->assertSame(0, (int) JobRoleMonthlyStat::query()->where('job_role_id', $roleB->id)->sum('posting_count'));
        $this->assertSame(JobPostingStatus::Rejected, $approvedOnA->fresh()->status);
    }
}
