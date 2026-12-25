<?php

namespace Tests\Feature\Api\V1\Employer;

use App\Enums\ApprovalStatus;
use App\Enums\SkillLevel;
use App\Models\Company;
use App\Models\JobPosting;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class JobPostingReadTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/employer/job-postings';

    public function test_guests_and_other_roles_cannot_access_employer_routes(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
        $this->getJson(self::URL.'/1')->assertUnauthorized();

        $this->actingAs(User::factory()->admin()->create());
        $this->getJson(self::URL)->assertForbidden();
        $this->getJson(self::URL.'/1')->assertForbidden();
    }

    public function test_counts_ignore_search_filters_pagination_other_companies_and_deleted_postings(): void
    {
        $user = User::factory()->employer()->create();
        $jobs = JobPosting::factory()->for($user->company);
        $jobs->create(['title' => 'Backend Developer']);
        $jobs->create(['title' => 'Backend Lead']);
        $jobs->create(['title' => 'Designer']);
        $jobs->approved()->create(['title' => 'Backend Engineer']);
        $jobs->create(['title' => 'Backend Deleted'])->delete();
        JobPosting::factory()->create(['title' => 'Backend Elsewhere']);

        $this->actingAs($user)->getJson(self::URL.'?status=draft&q=Backend&per_page=1')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonMissingPath('data.0.description')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.status_counts', [
                'all' => 4, 'draft' => 3, 'approved' => 1, 'rejected' => 0, 'closed' => 0,
            ])->assertJsonPath('links.next', fn ($url) => str_contains($url, 'q=Backend'));
    }

    public function test_empty_company_cannot_load_foreign_or_deleted_postings(): void
    {
        $user = User::factory()->employer()->create();
        $foreign = JobPosting::factory()->create();
        $deleted = JobPosting::factory()->for($user->company)->create();
        $deleted->delete();

        $this->actingAs($user)->getJson(self::URL)->assertOk()
            ->assertJsonPath('data', [])->assertJsonPath('meta.status_counts.all', 0);
        foreach ([$foreign->id, $deleted->id, 99999] as $id) {
            $this->getJson(self::URL.'/'.$id)->assertNotFound()->assertJsonPath('code', 'NOT_FOUND');
        }
    }

    public function test_detail_retains_removed_references_and_pivot_values(): void
    {
        $user = User::factory()->employer()->create();
        $job = JobPosting::factory()->for($user->company)->create(['expires_at' => now()->subDay()]);
        $skill = Skill::factory()->create();
        $job->skills()->attach($skill, ['required_level' => 3, 'is_required' => true]);
        $job->jobRole->delete();
        $skill->delete();

        $this->actingAs($user)->getJson(self::URL.'/'.$job->id)->assertOk()
            ->assertJsonPath('data.description', $job->description)
            ->assertJsonPath('data.job_role.is_available', false)
            ->assertJsonPath('data.skills_count', 1)
            ->assertJsonPath('data.skills.0.is_available', false)
            ->assertJsonPath('data.skills.0.required_level', SkillLevel::Intermediate->toArray())
            ->assertJsonPath('data.skills.0.is_required', true)
            ->assertJsonPath('data.is_expired', true)
            ->assertJsonPath('data.expires_at', $job->expires_at->toIso8601String());

        $this->getJson(self::URL)->assertOk()->assertJsonPath('data.0.skills_count', 1)
            ->assertJsonPath('data.0.job_role.is_available', false);
    }

    public function test_rejected_role_is_unavailable_but_pending_skill_remains_selectable(): void
    {
        $user = User::factory()->employer()->create();
        $job = JobPosting::factory()->for($user->company)->create(['expires_at' => now()->addDay()]);
        $job->jobRole->update(['status' => ApprovalStatus::Rejected]);
        $skill = Skill::factory()->create(['status' => ApprovalStatus::Pending]);
        $job->skills()->attach($skill, ['required_level' => 1, 'is_required' => false]);

        $this->actingAs($user)->getJson(self::URL.'/'.$job->id)->assertOk()
            ->assertJsonPath('data.job_role.is_available', false)
            ->assertJsonPath('data.skills.0.skill_id', $skill->id)
            ->assertJsonPath('data.skills.0.is_available', true)
            ->assertJsonPath('data.skills.0.is_mapped', false)
            ->assertJsonPath('data.skills.0.is_required', false)
            ->assertJsonPath('data.is_expired', false);
    }

    public function test_invalid_filters_return_validation_errors(): void
    {
        $this->actingAs(User::factory()->employer()->create())
            ->getJson(self::URL.'?per_page=51&page=0&status=bad')
            ->assertUnprocessable()->assertJsonValidationErrors(['status', 'page', 'per_page'])
            ->assertJsonPath('errors.status.0', 'สถานะประกาศงานไม่ถูกต้อง');
    }

    public static function companyStatuses(): array
    {
        return [
            [ApprovalStatus::Approved, true, true],
            [ApprovalStatus::Pending, false, false],
            [ApprovalStatus::Rejected, false, false],
        ];
    }

    #[DataProvider('companyStatuses')]
    public function test_policy_for_each_company_status(ApprovalStatus $status, bool $draft, bool $submit): void
    {
        $company = Company::factory()->create(['status' => $status]);
        $user = User::factory()->employer($company)->create();
        $job = JobPosting::factory()->for($company)->create();
        $foreign = JobPosting::factory()->create();

        $this->actingAs($user)->getJson(self::URL)->assertOk();
        $this->getJson(self::URL.'/'.$job->id)->assertOk()
            ->assertJsonPath('data.job_role.is_available', true)
            ->assertJsonPath('data.is_expired', false);
        $this->assertSame($draft, $user->can('create', JobPosting::class));
        $this->assertSame($submit, $user->can('submit', JobPosting::class));

        $permissions = [
            'view' => true,
            'update' => $draft,
            'submit' => $submit,
            'close' => $submit,
            'delete' => true,
        ];

        foreach ($permissions as $ability => $allowed) {
            $this->assertSame($allowed, $user->can($ability, $job));
            $this->assertFalse($user->can($ability, $foreign));
        }
    }
}
