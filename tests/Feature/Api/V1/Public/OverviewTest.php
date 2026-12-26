<?php

namespace Tests\Feature\Api\V1\Public;

use App\Enums\ApprovalStatus;
use App\Enums\JobPostingStatus;
use App\Models\Company;
use App\Models\JobPosting;
use App\Models\JobRole;
use App\Models\JobRoleCategory;
use App\Models\Skill;
use App\Models\SkillCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class OverviewTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/public/overview';

    public function test_returns_accurate_hero_counts_excluding_synonyms_suspended_expired_and_unapproved_records(): void
    {
        $activeCompany1 = Company::factory()->approved()->create();
        $activeCompany2 = Company::factory()->approved()->create();
        $suspendedCompany = Company::factory()->create(['status' => ApprovalStatus::Rejected]);

        $roleCat = JobRoleCategory::factory()->create(['slug' => 'it-digital']);
        $canonicalRole = JobRole::factory()->for($roleCat, 'category')->create(['name' => 'Backend Developer']);
        // Keyword role, unmapped pending role, and soft-deleted role must NOT inflate approved_job_roles count
        JobRole::factory()->create([
            'job_role_category_id' => null,
            'canonical_id' => $canonicalRole->id,
            'status' => ApprovalStatus::Approved,
        ]);
        JobRole::factory()->create([
            'job_role_category_id' => null,
            'canonical_id' => null,
            'status' => ApprovalStatus::Pending,
        ]);
        JobRole::factory()->for($roleCat, 'category')->create()->delete();

        $skillCat = SkillCategory::factory()->create();
        $canonicalSkill1 = Skill::factory()->for($skillCat, 'category')->create(['name' => 'SQL']);
        $canonicalSkill2 = Skill::factory()->for($skillCat, 'category')->create(['name' => 'Docker']);
        // Keyword skill and unmapped pending skill must NOT inflate approved_skills count
        Skill::factory()->create([
            'skill_category_id' => null,
            'canonical_id' => $canonicalSkill1->id,
            'status' => ApprovalStatus::Approved,
        ]);
        $unmappedSkill = Skill::factory()->pending()->create([
            'skill_category_id' => null,
            'canonical_id' => null,
        ]);
        Skill::factory()->for($skillCat, 'category')->create()->delete();

        // Published postings on job board:
        // 1) Active posting with canonical skill -> published = YES, stats = YES
        JobPosting::factory()->for($activeCompany1)->for($canonicalRole)->approved()->create()
            ->skills()->attach($canonicalSkill1, ['required_level' => 3, 'is_required' => true]);

        // 2) Active posting with unmapped pending skill -> published = YES (live on board!), stats = NO
        JobPosting::factory()->for($activeCompany2)->for($canonicalRole)->approved()->create([
            'expires_at' => now()->addDays(10),
        ])->skills()->attach($unmappedSkill, ['required_level' => 3, 'is_required' => true]);

        // Non-published postings:
        // - Closed posting (not currently open, though counted in stats!)
        JobPosting::factory()->for($activeCompany1)->for($canonicalRole)->approved()->create([
            'status' => JobPostingStatus::Closed,
            'closed_at' => now(),
        ])->skills()->attach($canonicalSkill2, ['required_level' => 3, 'is_required' => true]);

        // - Expired posting
        JobPosting::factory()->for($activeCompany1)->for($canonicalRole)->approved()->create([
            'expires_at' => now()->subMinute(),
        ])->skills()->attach($canonicalSkill1, ['required_level' => 3, 'is_required' => true]);

        // - Draft & Rejected postings
        JobPosting::factory()->for($activeCompany1)->for($canonicalRole)->create([
            'status' => JobPostingStatus::Draft,
        ]);
        JobPosting::factory()->for($activeCompany1)->for($canonicalRole)->create([
            'status' => JobPostingStatus::Rejected,
        ]);

        // - Posting from suspended company
        JobPosting::factory()->for($suspendedCompany)->for($canonicalRole)->approved()->create()
            ->skills()->attach($canonicalSkill1, ['required_level' => 3, 'is_required' => true]);

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.counts', [
                'published_postings' => 2,
                'approved_companies' => 2,
                'approved_job_roles' => 1,
                'approved_skills' => 2,
            ])
            // Top role historical stats count 1 active + 1 closed + 1 expired mapped posting = 3 (excluding unmapped & suspended!)
            ->assertJsonPath('data.top_job_roles.0.id', $canonicalRole->id)
            ->assertJsonPath('data.top_job_roles.0.total_approved_postings', 3);
    }

    public function test_returns_top_6_canonical_job_roles_sorted_by_postings_desc_then_name_asc_matching_job_roles_api(): void
    {
        $category = JobRoleCategory::factory()->create([
            'name' => 'เทคโนโลยีสารสนเทศและดิจิทัล',
            'slug' => 'it-digital',
        ]);
        $skill = Skill::factory()->create();

        // Create 7 canonical roles to verify limit(6) and tie-breaking by name ASC
        $specs = [
            ['name' => 'Backend Developer', 'slug' => 'backend-developer', 'direct' => 3, 'keyword' => 2], // 5
            ['name' => 'Frontend Developer', 'slug' => 'frontend-developer', 'direct' => 4, 'keyword' => 0], // 4
            ['name' => 'Data Analyst', 'slug' => 'data-analyst', 'direct' => 2, 'keyword' => 1], // 3
            ['name' => 'Automation Engineer', 'slug' => 'automation-engineer', 'direct' => 2, 'keyword' => 0], // 2 (tie: A before Q)
            ['name' => 'QA Engineer', 'slug' => 'qa-engineer', 'direct' => 2, 'keyword' => 0], // 2 (tie)
            ['name' => 'UX/UI Designer', 'slug' => 'ux-ui-designer', 'direct' => 1, 'keyword' => 0], // 1
            ['name' => 'Zebra Specialist', 'slug' => 'zebra-specialist', 'direct' => 0, 'keyword' => 0], // 0 (7th -> cut off)
        ];

        foreach ($specs as $spec) {
            $role = JobRole::factory()->for($category, 'category')->create([
                'name' => $spec['name'],
                'slug' => $spec['slug'],
            ]);

            for ($i = 0; $i < $spec['direct']; $i++) {
                JobPosting::factory()->for($role)->approved()->create()
                    ->skills()->attach($skill, ['required_level' => 3, 'is_required' => true]);
            }

            if ($spec['keyword'] > 0) {
                $kwRole = JobRole::factory()->create([
                    'job_role_category_id' => null,
                    'canonical_id' => $role->id,
                    'status' => ApprovalStatus::Approved,
                ]);

                for ($i = 0; $i < $spec['keyword']; $i++) {
                    JobPosting::factory()->for($kwRole)->approved()->create()
                        ->skills()->attach($skill, ['required_level' => 4, 'is_required' => true]);
                }
            }
        }

        $overview = $this->getJson(self::URL)->assertOk();
        $topRoles = $overview->json('data.top_job_roles');

        $this->assertCount(6, $topRoles);
        $this->assertSame(
            [
                'Backend Developer',
                'Frontend Developer',
                'Data Analyst',
                'Automation Engineer',
                'QA Engineer',
                'UX/UI Designer',
            ],
            array_column($topRoles, 'name'),
        );
        $this->assertSame([5, 4, 3, 2, 2, 1], array_column($topRoles, 'total_approved_postings'));
        $this->assertSame(
            ['id' => $category->id, 'name' => 'เทคโนโลยีสารสนเทศและดิจิทัล', 'slug' => 'it-digital'],
            $topRoles[0]['category'],
        );

        // Verify total_approved_postings matches GET /api/v1/public/job-roles 100%
        $allRolesBySlug = collect($this->getJson('/api/v1/public/job-roles')->assertOk()->json('data'))
            ->keyBy('slug');

        foreach ($topRoles as $topRole) {
            $this->assertSame(
                $allRolesBySlug[$topRole['slug']]['total_approved_postings'],
                $topRole['total_approved_postings'],
            );
        }
    }

    public function test_caches_overview_for_5_minutes_and_refreshes_on_cache_forget_or_ttl_expiry(): void
    {
        Company::factory()->approved()->create();

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.counts.approved_companies', 1);

        // Creating another company directly in DB without Cache::forget keeps cached response within 5 min
        Company::factory()->approved()->create();

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.counts.approved_companies', 1);

        // Explicit Cache::forget('public_overview') refreshes immediately
        Cache::forget('public_overview');

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.counts.approved_companies', 2);

        // Adding a 3rd company and advancing past 300s TTL refreshes automatically
        Company::factory()->approved()->create();
        $this->travel(301)->seconds();

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.counts.approved_companies', 3);
    }
}
