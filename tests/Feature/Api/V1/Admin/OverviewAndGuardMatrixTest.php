<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Enums\ApprovalStatus;
use App\Enums\JobPostingStatus;
use App\Models\Company;
use App\Models\JobPosting;
use App\Models\JobRole;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class OverviewAndGuardMatrixTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/admin/overview';

    protected function setUp(): void
    {
        parent::setUp();
        config(['sanctum.stateful' => ['localhost']]);
        $this->withHeader('Origin', 'http://localhost');
    }

    public function test_every_admin_route_rejects_guests_and_employers(): void
    {
        $role = JobRole::factory()->create();
        $skill = Skill::factory()->create();
        $posting = JobPosting::factory()->create(['job_role_id' => $role->id]);
        $ids = [
            'company' => $posting->company_id,
            'jobPosting' => $posting->id,
            'jobRole' => $role->id,
            'jobRoleCategory' => $role->job_role_category_id,
            'skill' => $skill->id,
            'skillCategory' => $skill->skill_category_id,
        ];
        $keyword = JobRole::factory()->create(['canonical_id' => $role->id]);
        $alias = Skill::factory()->create(['canonical_id' => $skill->id]);
        $routes = [];
        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/v1/admin/')) {
                continue;
            }
            $ids['keyword'] = in_array('skill', $route->parameterNames(), true) ? $alias->id : $keyword->id;
            $url = preg_replace_callback('/\{(\w+)\}/', fn ($match) => $ids[$match[1]], $route->uri());
            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $routes[] = [$method, '/'.$url];
            }
        }
        $this->assertGreaterThanOrEqual(36, count($routes));
        foreach ($routes as [$method, $url]) {
            $this->json($method, $url)->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
        }

        $this->actingAs(User::factory()->employer()->create());
        foreach ($routes as [$method, $url]) {
            $this->json($method, $url)->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
        }
    }

    public function test_empty_dashboard_and_inactive_admin(): void
    {
        $this->actingAs(User::factory()->admin()->create(['is_active' => false]))
            ->getJson(self::URL)->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->getJson(self::URL)
            ->assertOk()->assertExactJson(['data' => [
                'queues' => ['unmapped_skills_count' => 0, 'unmapped_job_roles_count' => 0, 'postings_pending_mapping_count' => 0],
                'totals' => [
                    'published_postings_count' => 0,
                    'active_companies_count' => 0,
                    'suspended_companies_count' => 0,
                    'canonical_job_roles_count' => 0,
                    'canonical_skills_count' => 0,
                ],
                'recent_unmapped_skills' => [],
                'recent_unmapped_job_roles' => [],
                'recent_companies' => [],
                'recent_job_postings' => [],
            ]]);
    }

    public function test_mapping_counts_each_eligible_posting_once_and_excludes_drafts(): void
    {
        $company = Company::factory()->approved()->create();
        $user = User::factory()->employer()->create(['company_id' => $company->id]);
        $role = JobRole::factory()->create(['status' => ApprovalStatus::Pending, 'requested_by' => $user->id]);
        $skills = Skill::factory()->pending()->count(2)->create(['requested_by' => $user->id]);
        $fields = ['company_id' => $company->id, 'job_role_id' => $role->id];
        $post = JobPosting::factory()->approved()->create($fields);
        $post->skills()->attach($skills->modelKeys(), ['required_level' => 2, 'is_required' => true]);
        JobPosting::factory()->create($fields);
        $closed = JobPosting::factory()->approved()->create([
            'company_id' => $company->id, 'status' => JobPostingStatus::Closed,
        ]);
        $closed->skills()->attach($skills->first(), ['required_level' => 1, 'is_required' => true]);
        $suspended = Company::factory()->create(['status' => ApprovalStatus::Rejected]);
        JobPosting::factory()->approved()->create([
            'job_role_id' => $role->id, 'company_id' => $suspended->id, 'status' => JobPostingStatus::Closed,
        ]);

        $this->actingAs(User::factory()->admin()->create())->getJson(self::URL)
            ->assertOk()->assertJsonPath('data.queues.unmapped_skills_count', 2)
            ->assertJsonPath('data.queues.unmapped_job_roles_count', 1)
            ->assertJsonPath('data.queues.postings_pending_mapping_count', 2)
            ->assertJsonPath('data.totals.published_postings_count', 1)
            ->assertJsonPath('data.totals.active_companies_count', 1)
            ->assertJsonPath('data.totals.suspended_companies_count', 1)
            ->assertJsonPath('data.recent_unmapped_job_roles.0.postings_count', 2)
            ->assertJsonPath('data.recent_unmapped_skills.0.requested_by_company', $company->name)
            ->assertJsonPath('data.recent_job_postings.0.is_counted_in_stats', false)
            ->assertJsonCount(3, 'data.recent_job_postings')
            ->assertJsonFragment(['contact_email' => $user->email, 'published_postings_count' => 1]);
    }

    public function test_keywords_resolve_to_canonical_names_and_do_not_inflate_totals(): void
    {
        $role = JobRole::factory()->create();
        $keyword = JobRole::factory()->create(['canonical_id' => $role->id]);
        $skill = Skill::factory()->create();
        $alias = Skill::factory()->create(['canonical_id' => $skill->id]);
        $posting = JobPosting::factory()->approved()->create(['job_role_id' => $keyword->id]);
        $posting->skills()->attach($alias, ['required_level' => 3, 'is_required' => true]);

        $this->actingAs(User::factory()->admin()->create())->getJson(self::URL)
            ->assertOk()->assertJsonPath('data.totals.canonical_job_roles_count', 1)
            ->assertJsonPath('data.totals.canonical_skills_count', 1)
            ->assertJsonPath('data.recent_job_postings.0.job_role_name', $role->name)
            ->assertJsonPath('data.recent_job_postings.0.status.value', 'approved')
            ->assertJsonPath('data.recent_job_postings.0.is_counted_in_stats', true);
    }

    public function test_recent_lists_are_newest_first_and_limited_independently_of_totals(): void
    {
        $expected = [];
        foreach (range(0, 5) as $days) {
            $date = ['created_at' => now()->subDays($days)];
            $company = Company::factory()->approved()->create($date);
            $role = JobRole::factory()->create($date + ['status' => ApprovalStatus::Pending]);
            $skill = Skill::factory()->pending()->create($date);
            $post = JobPosting::factory()->approved()->create([
                'approved_at' => $date['created_at'], 'company_id' => $company->id, 'job_role_id' => $role->id,
            ]);
            $expected['recent_companies'][] = $company->id;
            $expected['recent_unmapped_job_roles'][] = $role->id;
            $expected['recent_unmapped_skills'][] = $skill->id;
            $expected['recent_job_postings'][] = $post->id;
        }

        $response = $this->actingAs(User::factory()->admin()->create())->getJson(self::URL)
            ->assertOk()->assertJsonPath('data.queues.unmapped_skills_count', 6)
            ->assertJsonPath('data.totals.published_postings_count', 6);
        foreach ($expected as $key => $ids) {
            $this->assertSame(array_slice($ids, 0, 5), array_column($response->json("data.$key"), 'id'));
        }
    }
}
