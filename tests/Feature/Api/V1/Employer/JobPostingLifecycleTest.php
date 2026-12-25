<?php

namespace Tests\Feature\Api\V1\Employer;

use App\Actions\Analytics\RecalculateJobRoleStats;
use App\Enums\ApprovalStatus;
use App\Enums\JobPostingStatus;
use App\Models\Company;
use App\Models\JobPosting;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class JobPostingLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/employer/job-postings/';

    private function employer(ApprovalStatus $status = ApprovalStatus::Approved): Company
    {
        $company = Company::factory()->create(['status' => $status]);
        config(['sanctum.stateful' => ['localhost']]);
        $this->withHeader('Origin', 'http://localhost');
        $this->actingAs(User::factory()->employer($company)->create());

        return $company;
    }

    public function test_submit_publishes_immediately_and_withdraw_is_removed(): void
    {
        $job = JobPosting::factory()->for($this->employer())->create([
            'status' => JobPostingStatus::Rejected,
            'rejection_reason' => 'ข้อมูลไม่ครบ',
        ]);
        $job->skills()->attach(Skill::factory()->create(), ['required_level' => 3, 'is_required' => true]);
        $url = self::URL.$job->id;

        $this->postJson($url.'/submit')->assertOk()->assertJsonPath('data.status.value', 'approved');
        $this->assertNull($job->refresh()->rejection_reason);
        $this->assertNotNull($job->submitted_at);
        $this->postJson($url.'/submit')->assertConflict()->assertJsonPath('code', 'CONFLICT');
        $this->assertNotNull($job->approved_at);
        $this->postJson($url.'/withdraw')->assertNotFound();
    }

    public function test_ownership_precedes_validation_and_status_checks(): void
    {
        $this->employer();
        $url = self::URL.JobPosting::factory()->create()->id;
        foreach (['submit', 'close'] as $action) {
            $this->postJson($url.'/'.$action)->assertNotFound()->assertJsonPath('code', 'NOT_FOUND');
        }
        $this->deleteJson($url)->assertNotFound();
    }

    public function test_company_permissions(): void
    {
        $job = JobPosting::factory()->for($this->employer(ApprovalStatus::Pending))
            ->create();
        $url = self::URL.$job->id;
        $this->postJson($url.'/submit')->assertForbidden();
        $this->postJson($url.'/close')->assertForbidden();

        $job = JobPosting::factory()->for($this->employer(ApprovalStatus::Rejected))->create();
        $url = self::URL.$job->id;
        foreach (['submit', 'close'] as $action) {
            $this->postJson($url.'/'.$action)->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
        }
        $this->mock(RecalculateJobRoleStats::class)->shouldNotReceive('execute');
        $this->deleteJson($url)->assertOk()->assertJsonPath('data', null);
        $this->assertSoftDeleted($job);
    }

    public static function invalidDrafts(): array
    {
        return [
            ['empty', 'skills'], ['optional', 'skills'], ['removed', 'skills'],
            ['disabled', 'skills'], ['too_many', 'skills'], ['role', 'job_role_id'],
            ['expired', 'expires_at'],
        ];
    }

    #[DataProvider('invalidDrafts')]
    public function test_submit_rechecks_stored_data(string $case, string $field): void
    {
        $job = JobPosting::factory()->for($this->employer())->create([
            'expires_at' => $case === 'expired' ? now()->subDay() : null,
        ]);
        if ($case !== 'empty') {
            $skills = Skill::factory()->count($case === 'too_many' ? 16 : 1)->create();
            $job->skills()->attach($skills, ['required_level' => 3, 'is_required' => $case !== 'optional']);
            if ($case === 'removed') {
                $skills->first()->delete();
            }
            if ($case === 'disabled') {
                $skills->first()->update(['status' => ApprovalStatus::Rejected]);
            }
        }
        if ($case === 'role') {
            $job->jobRole->delete();
        }
        $this->postJson(self::URL.$job->id.'/submit')->assertUnprocessable()
            ->assertJsonPath('code', 'VALIDATION_ERROR')->assertJsonValidationErrors($field);
        $this->assertSame(JobPostingStatus::Draft, $job->refresh()->status);
    }

    public function test_invalid_transitions_are_conflicts(): void
    {
        $jobs = JobPosting::factory()->for($this->employer());
        $this->postJson(self::URL.$jobs->create()->id.'/close')->assertConflict();
        $closed = $jobs->create(['status' => JobPostingStatus::Closed]);
        $this->postJson(self::URL.$closed->id.'/submit')->assertConflict();
    }

    public function test_close_preserves_stats_until_deletion(): void
    {
        $job = JobPosting::factory()->for($this->employer())->approved()->create();
        $job->skills()->attach(Skill::factory()->create(), ['required_level' => 3, 'is_required' => true]);
        $stats = $this->spy(RecalculateJobRoleStats::class);
        $url = self::URL.$job->id;
        $this->postJson($url.'/close')->assertOk()->assertJsonPath('data.status.value', 'closed');
        $this->assertNotNull($job->refresh()->closed_at);
        $this->assertNotNull($job->approved_at);
        $stats->shouldNotHaveReceived('execute');
        $this->deleteJson($url)->assertOk();
        $this->assertSoftDeleted($job);
        $stats->shouldHaveReceived('execute')->once()->with($job->job_role_id);
    }

    public function test_pending_terms_allow_publication_without_statistics(): void
    {
        $job = JobPosting::factory()->for($this->employer())->create();
        $job->skills()->attach(Skill::factory()->pending()->create(), ['required_level' => 3, 'is_required' => true]);
        $this->mock(RecalculateJobRoleStats::class)->shouldNotReceive('execute');
        $this->postJson(self::URL.$job->id.'/submit')->assertOk()
            ->assertJsonPath('data.status.value', 'approved')
            ->assertJsonPath('data.is_counted_in_stats', false);
    }

    public function test_deleting_approved_job_recalculates_only_its_role(): void
    {
        $job = JobPosting::factory()->for($this->employer())->approved()->create();
        $job->skills()->attach(Skill::factory()->create(), ['required_level' => 3, 'is_required' => true]);
        $this->mock(RecalculateJobRoleStats::class)->shouldReceive('execute')->once()->with($job->job_role_id);
        $this->deleteJson(self::URL.$job->id)->assertOk();
        $this->assertSoftDeleted($job);
    }
}
