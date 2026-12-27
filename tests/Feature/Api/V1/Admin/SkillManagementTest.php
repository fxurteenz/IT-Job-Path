<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Actions\Analytics\RecalculateJobRoleStats;
use App\Enums\ApprovalStatus;
use App\Enums\JobPostingStatus;
use App\Enums\SkillLevel;
use App\Models\Company;
use App\Models\JobPosting;
use App\Models\JobRole;
use App\Models\JobRoleMonthlyStat;
use App\Models\JobRoleSkillMonthlyStat;
use App\Models\Skill;
use App\Models\SkillCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SkillManagementTest extends TestCase
{
    use RefreshDatabase;

    private const CAT_URL = '/api/v1/admin/skill-categories';

    private const SKILL_URL = '/api/v1/admin/skills';

    protected function setUp(): void
    {
        parent::setUp();

        config(['sanctum.stateful' => ['localhost']]);
        $this->withHeader('Origin', 'http://localhost');
    }

    public function test_enforces_admin_auth_role_and_spa_csrf_guards_on_skill_routes(): void
    {
        $category = SkillCategory::factory()->create();
        $skill = Skill::factory()->for($category, 'category')->create();

        $this->getJson(self::CAT_URL)->assertUnauthorized();
        $this->getJson(self::SKILL_URL)->assertUnauthorized();

        $employer = User::factory()->employer()->create();
        $this->actingAs($employer)->getJson(self::CAT_URL)->assertForbidden();
        $this->actingAs($employer)->postJson(self::CAT_URL, ['name' => 'ใหม่'])->assertForbidden();
        $this->actingAs($employer)->getJson(self::SKILL_URL)->assertForbidden();
        $this->actingAs($employer)->postJson(self::SKILL_URL, ['name' => 'Go', 'skill_category_id' => $category->id])->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->withHeader('Origin', 'https://evil.invalid')
            ->postJson(self::CAT_URL, ['name' => 'ใหม่'])
            ->assertStatus(419)
            ->assertJsonPath('code', 'CSRF_MISMATCH');

        $this->actingAs($admin)
            ->withHeader('Origin', 'https://evil.invalid')
            ->deleteJson(self::SKILL_URL.'/'.$skill->id)
            ->assertStatus(419);
    }

    public function test_skill_categories_crud_auto_sort_order_auto_slug_and_409_when_trashed_skill_linked(): void
    {
        $admin = User::factory()->admin()->create();

        $catA = SkillCategory::factory()->create(['name' => 'ซอฟต์แวร์', 'sort_order' => 2]);
        $catB = SkillCategory::factory()->create(['name' => 'ข้อมูล', 'sort_order' => 1]);

        $canonicalSkill = Skill::factory()->for($catA, 'category')->create();
        // Keyword & pending skill should not inflate canonical_skills_count
        Skill::factory()->create(['skill_category_id' => null, 'canonical_id' => $canonicalSkill->id]);
        Skill::factory()->pending()->create(['skill_category_id' => null]);

        // List ordered by sort_order ASC
        $this->actingAs($admin)
            ->getJson(self::CAT_URL)
            ->assertOk()
            ->assertJsonPath('data.0.id', $catB->id)
            ->assertJsonPath('data.0.canonical_skills_count', 0)
            ->assertJsonPath('data.1.id', $catA->id)
            ->assertJsonPath('data.1.canonical_skills_count', 1);

        // Create without slug or sort_order -> auto slug + max(sort_order)+1 = 3
        $created = $this->actingAs($admin)
            ->postJson(self::CAT_URL, ['name' => 'ความปลอดภัยไซเบอร์'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'ความปลอดภัยไซเบอร์')
            ->assertJsonPath('data.sort_order', 3)
            ->assertJsonPath('data.canonical_skills_count', 0);

        $newCatId = $created->json('data.id');
        $this->assertNotEmpty($created->json('data.slug'));

        // Duplicate name fails 422
        $this->actingAs($admin)
            ->postJson(self::CAT_URL, ['name' => 'ซอฟต์แวร์'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'ชื่อหมวดหมู่นี้มีอยู่ในระบบแล้ว');

        // PUT unknown category returns 404 before 422
        $this->actingAs($admin)
            ->putJson(self::CAT_URL.'/999999', ['name' => ''])
            ->assertNotFound();

        // Update name while keeping sort_order when omitted
        $this->actingAs($admin)
            ->putJson(self::CAT_URL.'/'.$newCatId, ['name' => 'เครือข่ายและความปลอดภัย'])
            ->assertOk()
            ->assertJsonPath('data.name', 'เครือข่ายและความปลอดภัย')
            ->assertJsonPath('data.sort_order', 3);

        // Delete empty category succeeds
        $this->actingAs($admin)
            ->deleteJson(self::CAT_URL.'/'.$newCatId)
            ->assertOk()
            ->assertJsonPath('data', null);

        // Even after soft-deleting $canonicalSkill, deleting $catA must return 409 CONFLICT (withTrashed check)
        $canonicalSkill->delete();
        $this->actingAs($admin)
            ->deleteJson(self::CAT_URL.'/'.$catA->id)
            ->assertConflict()
            ->assertJsonPath('code', 'CONFLICT');
    }

    public function test_lists_canonical_and_unmapped_skills_creates_with_keywords_updates_and_soft_deletes_group(): void
    {
        $admin = User::factory()->admin()->create();
        $cat = SkillCategory::factory()->create(['name' => 'การพัฒนาซอฟต์แวร์']);
        $company = Company::factory()->approved()->create(['name' => 'บริษัท เทคคอร์ป จำกัด']);
        $employer = User::factory()->employer($company)->create(['name' => 'สมชาย HR']);
        $role = JobRole::factory()->create();

        // Create canonical skill with initial keywords (no slug in payload)
        Cache::put('public_overview', ['cached' => true], 300);
        $res = $this->actingAs($admin)
            ->postJson(self::SKILL_URL, [
                'name' => 'JavaScript',
                'skill_category_id' => $cat->id,
                'description' => 'ภาษาหลักของเว็บ',
                'keywords' => ['JS', 'ECMAScript'],
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'JavaScript')
            ->assertJsonPath('data.slug', 'javascript')
            ->assertJsonCount(2, 'data.keywords')
            ->assertJsonPath('data.keywords.0.name', 'ECMAScript')
            ->assertJsonPath('data.keywords.1.name', 'JS');

        $this->assertNull(Cache::get('public_overview'));
        $jsId = $res->json('data.id');
        $jsAliasId = $res->json('data.keywords.1.id');

        // Duplicate keyword or case-insensitive duplicate primary name fails 422
        $this->actingAs($admin)
            ->postJson(self::SKILL_URL, [
                'name' => 'javascript',
                'skill_category_id' => $cat->id,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'ชื่อทักษะนี้มีอยู่ในระบบแล้ว');

        // Attach postings: 1 approved on canonical, 1 approved on keyword 'JS', 1 draft on canonical (draft ignored!)
        JobPosting::factory()->for($role)->approved()->create()
            ->skills()->attach($jsId, ['required_level' => 3, 'is_required' => true]);
        JobPosting::factory()->for($role)->approved()->create()
            ->skills()->attach($jsAliasId, ['required_level' => 4, 'is_required' => true]);
        JobPosting::factory()->for($role)->create(['status' => JobPostingStatus::Draft])
            ->skills()->attach($jsId, ['required_level' => 2, 'is_required' => true]);

        // Unmapped pending skill requested by employer
        $unmapped = Skill::factory()->pending()->create([
            'skill_category_id' => null,
            'canonical_id' => null,
            'name' => 'Bun Runtime',
            'requested_by' => $employer->id,
        ]);

        // Deep search ?q=ECMA finds canonical JavaScript and reports direct=1, keyword=1, total=2
        $this->actingAs($admin)
            ->getJson(self::SKILL_URL.'?q=ECMA')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $jsId)
            ->assertJsonPath('data.0.direct_postings_count', 1)
            ->assertJsonPath('data.0.total_postings_count', 2)
            ->assertJsonPath('meta.group_counts', [
                'canonical' => 1,
                'unmapped' => 1,
            ]);

        // List group=unmapped shows requester user & company
        $this->actingAs($admin)
            ->getJson(self::SKILL_URL.'?group=unmapped')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $unmapped->id)
            ->assertJsonPath('data.0.requested_by', [
                'user_name' => 'สมชาย HR',
                'company_name' => 'บริษัท เทคคอร์ป จำกัด',
            ]);

        // PUT on unmapped or keyword returns 404
        $this->actingAs($admin)
            ->putJson(self::SKILL_URL.'/'.$unmapped->id, [
                'name' => 'Bun',
                'skill_category_id' => $cat->id,
            ])
            ->assertNotFound();

        // Update canonical skill
        $this->actingAs($admin)
            ->putJson(self::SKILL_URL.'/'.$jsId, [
                'name' => 'JavaScript (ESNext)',
                'skill_category_id' => $cat->id,
                'description' => 'อัปเดตคำอธิบาย',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'JavaScript (ESNext)');

        // Populate stats, then soft-delete canonical skill -> soft-deletes keywords & removes from stats
        app(RecalculateJobRoleStats::class)->execute($role->id);
        $this->assertSame(2, (int) JobRoleMonthlyStat::query()->where('job_role_id', $role->id)->sum('posting_count'));

        $this->actingAs($admin)
            ->deleteJson(self::SKILL_URL.'/'.$jsId)
            ->assertOk();

        $this->assertSoftDeleted('skills', ['id' => $jsId]);
        $this->assertSoftDeleted('skills', ['id' => $jsAliasId]);
        $this->assertSame(0, (int) JobRoleMonthlyStat::query()->where('job_role_id', $role->id)->sum('posting_count'));
    }

    public function test_maps_unmapped_terms_merges_canonical_groups_manages_keywords_and_swaps_canonical(): void
    {
        $admin = User::factory()->admin()->create();
        $cat = SkillCategory::factory()->create();
        $role = JobRole::factory()->create();

        $unmapped1 = Skill::factory()->pending()->create([
            'skill_category_id' => null,
            'name' => 'ReactJS',
        ]);
        $unmapped2 = Skill::factory()->pending()->create([
            'skill_category_id' => null,
            'name' => 'React.js',
        ]);

        // Posting held back because unmapped1 is pending
        $posting1 = JobPosting::factory()->for($role)->approved()->create([
            'approved_at' => Carbon::parse('2026-12-10 10:00:00'),
        ]);
        $posting1->skills()->attach($unmapped1, ['raw_skill_name' => 'ReactJS', 'required_level' => 3, 'is_required' => true]);

        $posting2 = JobPosting::factory()->for($role)->approved()->create([
            'approved_at' => Carbon::parse('2026-12-11 10:00:00'),
        ]);
        $posting2->skills()->attach($unmapped2, ['raw_skill_name' => 'React.js', 'required_level' => 4, 'is_required' => true]);

        // 1. promote_canonical on unmapped1 -> posting1 immediately enters stats!
        $this->actingAs($admin)
            ->postJson(self::SKILL_URL.'/'.$unmapped1->id.'/map', [
                'mode' => 'promote_canonical',
                'name' => 'React',
                'skill_category_id' => $cat->id,
                'description' => 'UI Library',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'React');

        $this->assertSame(1, (int) JobRoleMonthlyStat::query()->where('job_role_id', $role->id)->sum('posting_count'));

        // Calling promote_canonical on an already approved skill returns 409
        $this->actingAs($admin)
            ->postJson(self::SKILL_URL.'/'.$unmapped1->id.'/map', [
                'mode' => 'promote_canonical',
                'skill_category_id' => $cat->id,
            ])
            ->assertConflict();

        // 2. map_keyword on unmapped2 -> maps under React ($unmapped1), posting2 immediately enters stats (total = 2)!
        $this->actingAs($admin)
            ->postJson(self::SKILL_URL.'/'.$unmapped2->id.'/map', [
                'mode' => 'map_keyword',
                'canonical_id' => $unmapped1->id,
            ])
            ->assertOk()
            ->assertJsonCount(1, 'data.keywords')
            ->assertJsonPath('data.keywords.0.id', $unmapped2->id);

        $this->assertSame(2, (int) JobRoleMonthlyStat::query()->where('job_role_id', $role->id)->sum('posting_count'));

        // 3. Add unused keyword directly & delete it -> hard-deleted (freed)
        $added = $this->actingAs($admin)
            ->postJson(self::SKILL_URL.'/'.$unmapped1->id.'/keywords', ['name' => 'React 19'])
            ->assertCreated()
            ->assertJsonCount(2, 'data.keywords');

        $unusedKwId = collect($added->json('data.keywords'))->firstWhere('name', 'React 19')['id'];

        $this->actingAs($admin)
            ->deleteJson(self::SKILL_URL.'/'.$unmapped1->id.'/keywords/'.$unusedKwId)
            ->assertOk()
            ->assertJsonCount(1, 'data.keywords');

        $this->assertDatabaseMissing('skills', ['id' => $unusedKwId]);

        // 4. Add custom level description to canonical $unmapped1, then swap-canonical to $unmapped2 ('React.js')!
        $unmapped1->levelDescriptions()->create([
            'level' => SkillLevel::Intermediate->value,
            'description' => 'พัฒนา Custom Hooks และจัดการ State ซับซ้อนได้',
        ]);

        $this->actingAs($admin)
            ->postJson(self::SKILL_URL.'/'.$unmapped1->id.'/swap-canonical', [
                'keyword_id' => $unmapped2->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.id', $unmapped2->id)
            ->assertJsonPath('data.name', 'React.js')
            ->assertJsonPath('data.keywords.0.id', $unmapped1->id);

        $this->assertDatabaseHas('skill_level_descriptions', [
            'skill_id' => $unmapped2->id,
            'level' => SkillLevel::Intermediate->value,
        ]);
        $this->assertSame(
            2,
            (int) JobRoleSkillMonthlyStat::query()
                ->where('job_role_id', $role->id)
                ->where('skill_id', $unmapped2->id)
                ->sum('posting_count'),
        );

        // 5. Merge another canonical skill (with its own child keyword) into $unmapped2 -> flattens to 1 level!
        $otherCanonical = Skill::factory()->for($cat, 'category')->create(['name' => 'React Native Web']);
        $otherChild = Skill::factory()->create([
            'skill_category_id' => null,
            'canonical_id' => $otherCanonical->id,
            'name' => 'RNW',
        ]);

        $this->actingAs($admin)
            ->postJson(self::SKILL_URL.'/'.$otherCanonical->id.'/map', [
                'mode' => 'map_keyword',
                'canonical_id' => $unmapped2->id,
            ])
            ->assertOk()
            ->assertJsonCount(3, 'data.keywords');

        $this->assertSame($unmapped2->id, $otherChild->fresh()->canonical_id);

        // 6. Removing a keyword that HAS linked postings ($unmapped1 used by $posting1) reverts it to pending (unmapped)!
        $this->actingAs($admin)
            ->deleteJson(self::SKILL_URL.'/'.$unmapped2->id.'/keywords/'.$unmapped1->id)
            ->assertOk()
            ->assertJsonPath('message', "ถอดคำพ้อง 'React' กลับไปยังคิวรอจัดกลุ่มเรียบร้อยแล้ว");

        $this->assertSame(ApprovalStatus::Pending, $unmapped1->fresh()->status);
        $this->assertNull($unmapped1->fresh()->canonical_id);
        // Posting 1 is now held back again, so only Posting 2 remains in stats!
        $this->assertSame(1, (int) JobRoleMonthlyStat::query()->where('job_role_id', $role->id)->sum('posting_count'));
    }

    public function test_rejecting_unmapped_garbage_skill_detaches_it_from_postings_and_unlocks_remaining_stats(): void
    {
        $admin = User::factory()->admin()->create();
        $role = JobRole::factory()->create();
        $validSql = Skill::factory()->create(['name' => 'SQL']);
        $garbage = Skill::factory()->pending()->create([
            'skill_category_id' => null,
            'name' => 'ขยันอดทน ไม่เกี่ยงงาน',
        ]);

        // Posting has valid SQL + garbage skill -> currently held back from stats (0)
        $posting = JobPosting::factory()->for($role)->approved()->create([
            'approved_at' => Carbon::parse('2026-12-12 10:00:00'),
        ]);
        $posting->skills()->attach([
            $validSql->id => ['raw_skill_name' => null, 'required_level' => 3, 'is_required' => true],
            $garbage->id => ['raw_skill_name' => 'ขยันอดทน ไม่เกี่ยงงาน', 'required_level' => 1, 'is_required' => false],
        ]);

        app(RecalculateJobRoleStats::class)->execute($role->id);
        $this->assertSame(0, (int) JobRoleMonthlyStat::query()->where('job_role_id', $role->id)->sum('posting_count'));

        // Rejecting an approved skill fails with 409
        $this->actingAs($admin)
            ->postJson(self::SKILL_URL.'/'.$validSql->id.'/reject')
            ->assertConflict();

        // Rejecting garbage skill detaches it from $posting and unlocks $posting for stats!
        $this->actingAs($admin)
            ->postJson(self::SKILL_URL.'/'.$garbage->id.'/reject')
            ->assertOk()
            ->assertJsonPath('data.id', $garbage->id)
            ->assertJsonPath('data.detached_postings_count', 1)
            ->assertJsonPath('message', 'ปฏิเสธคำทักษะและถอดออกจากประกาศงาน 1 รายการเรียบร้อยแล้ว');

        $this->assertSame(ApprovalStatus::Rejected, $garbage->fresh()->status);
        $this->assertCount(1, $posting->fresh()->skills);
        $this->assertSame(1, (int) JobRoleMonthlyStat::query()->where('job_role_id', $role->id)->sum('posting_count'));
        $this->assertSame(
            1,
            (int) JobRoleSkillMonthlyStat::query()
                ->where('job_role_id', $role->id)
                ->where('skill_id', $validSql->id)
                ->sum('posting_count'),
        );
    }
}
