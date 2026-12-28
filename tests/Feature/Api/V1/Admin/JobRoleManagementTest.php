<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Enums\ApprovalStatus;
use App\Enums\JobPostingStatus;
use App\Models\JobPosting;
use App\Models\JobRole;
use App\Models\JobRoleCategory;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

final class JobRoleManagementTest extends TestCase
{
    use RefreshDatabase;

    private const ROLES = '/api/v1/admin/job-roles';

    private const CATEGORIES = '/api/v1/admin/job-role-categories';

    private function login(): User
    {
        config(['sanctum.stateful' => ['localhost']]);
        $this->withHeader('Origin', 'http://localhost');
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        return $admin;
    }

    public function test_admin_access_and_validation(): void
    {
        $this->getJson(self::ROLES)->assertUnauthorized();
        $this->actingAs(User::factory()->employer()->create())->getJson(self::CATEGORIES)->assertForbidden();
        $this->login();
        $this->getJson(self::ROLES.'?per_page=51')->assertUnprocessable();
        $this->postJson(self::ROLES, [])->assertUnprocessable();
        $this->postJson(self::ROLES, ['name' => 'Tester', 'job_role_category_id' => JobRoleCategory::factory()->create()->id, 'keywords' => ['tester']])->assertUnprocessable();
        $this->deleteJson(self::ROLES.'/999')->assertNotFound();
    }

    public function test_inactive_admin_and_missing_spa_session_are_blocked(): void
    {
        $this->actingAs(User::factory()->admin()->create(['is_active' => false]))
            ->getJson(self::ROLES)->assertForbidden();
        $this->login();
        $this->withHeader('Origin', 'https://evil.invalid')->postJson(self::CATEGORIES, ['name' => 'ทดสอบ'])
            ->assertStatus(419)->assertJsonPath('code', 'CSRF_MISMATCH');
    }

    public function test_shared_validation_rejects_invalid_targets_and_duplicate_names(): void
    {
        $this->login();
        $role = JobRole::factory()->create(['name' => 'Developer']);
        $keyword = JobRole::factory()->create(['canonical_id' => $role->id]);
        $url = self::ROLES.'/'.$role->id;
        $this->postJson($url.'/map', ['mode' => 'promote_canonical'])->assertConflict();
        foreach ([$keyword->id, 999] as $target) {
            $this->postJson($url.'/map', ['mode' => 'map_keyword', 'canonical_id' => $target])
                ->assertUnprocessable()->assertJsonValidationErrors('canonical_id');
        }
        $this->postJson($url.'/keywords', ['name' => 'DEVELOPER'])->assertUnprocessable();
        $this->postJson(self::ROLES, [
            'name' => 'Engineer',
            'job_role_category_id' => $role->job_role_category_id,
            'keywords' => ['DEVELOPER', 'QA', 'qa'],
        ])->assertUnprocessable()->assertJsonValidationErrors(['keywords.0', 'keywords.2']);
        $this->postJson(self::ROLES, ['name' => 'developer', 'job_role_category_id' => $role->job_role_category_id])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
    }

    public function test_category_crud_and_restrict_even_after_soft_delete(): void
    {
        $this->login();
        $id = $this->postJson(self::CATEGORIES, ['name' => 'วิศวกรรม'])->assertCreated()->assertJsonPath('data.sort_order', 1)->json('data.id');
        $url = self::CATEGORIES.'/'.$id;
        $this->putJson($url, ['name' => 'วิศวกรรมศาสตร์', 'sort_order' => 0])->assertOk()->assertJsonPath('data.sort_order', 0);
        $role = JobRole::factory()->create(['job_role_category_id' => $id]);
        $this->getJson(self::CATEGORIES)->assertOk()->assertJsonPath('data.0.canonical_job_roles_count', 1);
        $this->deleteJson($url)->assertConflict();
        $role->delete();
        $this->deleteJson($url)->assertConflict()->assertJsonPath('code', 'CONFLICT');
        $role->forceDelete();
        $this->deleteJson($url)->assertOk();
        $this->assertDatabaseMissing('job_role_categories', ['id' => $id]);
    }

    public function test_create_search_edit_and_soft_delete_family(): void
    {
        $this->login();
        $category = JobRoleCategory::factory()->create();
        $data = ['name' => 'Engineer', 'job_role_category_id' => $category->id];
        $response = $this->postJson(self::ROLES, $data + ['keywords' => ['Coder']])->assertCreated();
        $url = self::ROLES.'/'.$response->json('data.id');
        $key = $response->json('data.keywords.0.id');
        JobPosting::factory()->create(['job_role_id' => $key]);
        JobPosting::factory()->approved()->create(['job_role_id' => $key]);
        JobRole::factory()->create();
        $this->getJson(self::ROLES.'?q=Coder&category_id='.$category->id)->assertOk()->assertJsonPath('data.0.name', 'Engineer')->assertJsonPath('data.0.total_postings_count', 1)->assertJsonPath('meta.total', 1)->assertJsonPath('meta.group_counts.canonical', 2);
        $this->putJson($url, ['name' => 'Developer'] + $data)->assertOk()->assertJsonPath('data.name', 'Developer');
        $this->deleteJson($url)->assertOk();
        $this->assertSoftDeleted('job_roles', ['id' => $key]);
        $this->assertSoftDeleted('job_roles', ['id' => $response->json('data.id')]);
    }

    public function test_keyword_removal_preserves_referenced_terms(): void
    {
        $this->login();
        $role = JobRole::factory()->create();
        $url = self::ROLES.'/'.$role->id.'/keywords';
        $key = $this->postJson($url, ['name' => 'QA'])->assertCreated()->json('data.keywords.0.id');
        $this->deleteJson($url.'/'.$key)->assertOk();
        $this->assertDatabaseMissing('job_roles', ['id' => $key]);
        $key = $this->postJson($url, ['name' => 'QA'])->assertCreated()->json('data.keywords.0.id');
        JobPosting::factory()->create(['job_role_id' => $key]);
        $this->deleteJson($url.'/'.$key)->assertOk();
        $this->getJson(self::ROLES.'?group=unmapped')->assertOk()->assertJsonPath('data.0.id', $key)->assertJsonPath('data.0.postings_count', 0);
    }

    public function test_promote_then_merge_without_nested_keywords(): void
    {
        $this->login();
        $role = JobRole::factory()->create(['status' => ApprovalStatus::Pending]);
        $target = JobRole::factory()->create();
        $url = self::ROLES.'/'.$role->id.'/map';
        $this->postJson($url, ['mode' => 'promote_canonical', 'job_role_category_id' => $target->job_role_category_id])->assertOk();
        $this->assertSame(ApprovalStatus::Approved, $role->refresh()->status);
        $child = JobRole::factory()->create(['canonical_id' => $role->id]);
        $this->postJson($url, ['mode' => 'map_keyword', 'canonical_id' => $role->id])->assertUnprocessable();
        $this->postJson($url, ['mode' => 'map_keyword', 'canonical_id' => $target->id])->assertOk()->assertJsonCount(2, 'data.keywords');
        $this->assertSame($target->id, $child->refresh()->canonical_id);
        $this->assertSame($target->id, $role->refresh()->canonical_id);
    }

    public function test_swap_rejects_foreign_keywords_and_transfers_all_siblings(): void
    {
        $this->login();
        $role = JobRole::factory()->create();
        [$key,$other] = JobRole::factory()->count(2)->create(['canonical_id' => $role->id]);
        $url = self::ROLES.'/'.$role->id.'/swap-canonical';
        $this->postJson($url, ['keyword_id' => JobRole::factory()->create()->id])->assertUnprocessable();
        $this->postJson($url, ['keyword_id' => $key->id])->assertOk()->assertJsonPath('data.id', $key->id)->assertJsonPath('data.description', $role->description);
        $this->assertNull($key->refresh()->canonical_id);
        $this->assertSame($key->id, $role->refresh()->canonical_id);
        $this->assertSame($key->id, $other->refresh()->canonical_id);
    }

    public function test_pending_mapping_swap_and_delete_rebuild_monthly_buckets(): void
    {
        $this->login();
        $this->withoutDefer();
        $main = JobRole::factory()->create();
        $term = JobRole::factory()->create(['status' => ApprovalStatus::Pending]);
        $posting = JobPosting::factory()->approved()->create(['job_role_id' => $term->id]);
        $posting->skills()->attach(Skill::factory()->create(), ['required_level' => 3, 'is_required' => true]);

        $this->postJson(self::ROLES.'/'.$term->id.'/map', [
            'mode' => 'map_keyword',
            'canonical_id' => $main->id,
        ])->assertOk();
        $this->assertDatabaseHas('job_role_monthly_stats', ['job_role_id' => $main->id, 'posting_count' => 1]);

        $this->postJson(self::ROLES.'/'.$main->id.'/swap-canonical', ['keyword_id' => $term->id])->assertOk();
        $this->assertDatabaseMissing('job_role_monthly_stats', ['job_role_id' => $main->id]);
        $this->assertDatabaseHas('job_role_skill_monthly_stats', ['job_role_id' => $term->id, 'level_3_count' => 1]);

        $this->deleteJson(self::ROLES.'/'.$term->id)->assertOk();
        $this->assertDatabaseCount('job_role_monthly_stats', 0);
        $this->assertDatabaseCount('job_role_skill_monthly_stats', 0);
    }

    public function test_reject_only_affects_non_drafts_on_this_pending_role(): void
    {
        $admin = $this->login();
        $role = JobRole::factory()->create(['status' => ApprovalStatus::Pending]);
        $url = self::ROLES.'/'.$role->id.'/reject';
        $draft = JobPosting::factory()->create(['job_role_id' => $role->id]);
        $published = JobPosting::factory()->approved()->create(['job_role_id' => $role->id]);
        $other = JobPosting::factory()->approved()->create();
        Cache::put('public_overview', 'cached');
        $this->postJson($url)->assertUnprocessable();
        $reason = ['rejection_reason' => 'ชื่อไม่เหมาะสม'];
        $this->postJson($url, $reason)->assertOk()->assertJsonPath('data.unpublished_postings_count', 1);
        $this->assertFalse(Cache::has('public_overview'));
        $this->assertSame(ApprovalStatus::Rejected, $role->refresh()->status);
        $this->assertSame(JobPostingStatus::Rejected, $published->refresh()->status);
        $this->assertNull($published->approved_at);
        $this->assertSame($admin->id, $published->reviewed_by);
        $this->assertSame($reason['rejection_reason'], $published->rejection_reason);
        $this->assertSame(JobPostingStatus::Draft, $draft->refresh()->status);
        $this->assertSame(JobPostingStatus::Approved, $other->refresh()->status);
        $this->postJson($url, $reason)->assertNotFound();
    }
}
