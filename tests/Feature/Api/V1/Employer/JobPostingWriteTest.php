<?php

namespace Tests\Feature\Api\V1\Employer;

use App\Actions\Analytics\RecalculateJobRoleStats;
use App\Enums\ApprovalStatus;
use App\Enums\EmploymentType;
use App\Enums\JobPostingStatus;
use App\Enums\SkillLevel;
use App\Enums\WorkMode;
use App\Models\Company;
use App\Models\JobPosting;
use App\Models\JobRole;
use App\Models\JobRoleMonthlyStat;
use App\Models\JobRoleSkillMonthlyStat;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class JobPostingWriteTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/employer/job-postings';

    protected function setUp(): void
    {
        parent::setUp();
        config(['sanctum.stateful' => ['localhost']]);
        $this->withHeader('Origin', 'http://localhost');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(JobRole $role, array $skills = [], array $overrides = []): array
    {
        return array_replace([
            'action' => 'save_draft',
            'title' => 'Backend Developer (Laravel)',
            'job_role_id' => $role->id,
            'description' => "พัฒนาและดูแลระบบ API ด้วย Laravel 13 และ MySQL\n\nวิธีสมัครงาน: hr@techcorp.local",
            'employment_type' => EmploymentType::FullTime->value,
            'work_mode' => WorkMode::Hybrid->value,
            'location' => 'กรุงเทพมหานคร (อโศก)',
            'salary_min' => 30000,
            'salary_max' => 45000,
            'positions' => 2,
            'expires_at' => now('Asia/Bangkok')->addMonth()->format('Y-m-d'),
            'skills' => $skills,
        ], $overrides);
    }

    private function approvedEmployer(): User
    {
        return User::factory()->employer(Company::factory()->approved()->create())->create();
    }

    public function test_keyword_reuses_id_and_preserves_spelling_until_replaced(): void
    {
        $this->actingAs($this->approvedEmployer());
        $role = JobRole::factory()->create();
        $canonical = Skill::factory()->create(['name' => 'JavaScript']);
        $keyword = Skill::factory()->create(['name' => 'JS', 'canonical_id' => $canonical->id, 'skill_category_id' => null]);
        $this->assertNotNull($canonical->category);
        $payload = $this->validPayload($role, [
            ['skill_name' => ' js ', 'required_level' => 3, 'is_required' => true],
        ], ['action' => 'submit']);
        $id = $this->postJson(self::URL, $payload)->assertCreated()
            ->assertJsonPath('data.status.value', 'approved')
            ->assertJsonPath('data.skills.0.skill_id', $keyword->id)
            ->assertJsonPath('data.skills.0.name', 'js')
            ->assertJsonPath('data.skills.0.canonical_name', 'JavaScript')
            ->assertJsonPath('data.skills.0.category_name', $canonical->category->name)
            ->assertJsonPath('data.unmapped_skills_count', 0)
            ->assertJsonPath('data.skills.0.is_mapped', true)
            ->assertJsonPath('data.is_counted_in_stats', true)
            ->json('data.id');
        $this->assertDatabaseCount('skills', 2);
        $this->assertNotNull(JobPosting::findOrFail($id)->approved_at);
        $this->getJson(self::URL)->assertOk()->assertJsonPath('data.0.is_counted_in_stats', true)
            ->assertJsonPath('data.0.unmapped_skills_count', 0);
        $payload['skills'][0] = ['skill_id' => $keyword->id, 'required_level' => 4, 'is_required' => true];
        $this->putJson(self::URL.'/'.$id, $payload)->assertOk()->assertJsonPath('data.skills.0.name', 'js')
            ->assertJsonPath('data.unmapped_skills_count', 0);
        $payload['skills'][] = ['skill_name' => 'New Skill', 'required_level' => 2, 'is_required' => false];
        $this->putJson(self::URL.'/'.$id, $payload)->assertOk()->assertJsonPath('data.is_counted_in_stats', false)
            ->assertJsonPath('data.unmapped_skills_count', 1);
        $this->getJson(self::URL)->assertOk()->assertJsonPath('data.0.unmapped_skills_count', 1);
        $this->getJson(self::URL.'/'.$id)->assertOk()->assertJsonPath('data.unmapped_skills_count', 1);
        $this->assertSame(0, (int) JobRoleMonthlyStat::where('job_role_id', $role->id)->sum('posting_count'));
    }

    public function test_role_keyword_uses_canonical_category_in_detail_and_list(): void
    {
        $this->actingAs($this->approvedEmployer());
        $canonical = JobRole::factory()->create();
        $role = JobRole::factory()->create(['canonical_id' => $canonical->id, 'job_role_category_id' => null]);
        $category = $canonical->category->name;
        $this->postJson(self::URL, $this->validPayload($role))->assertCreated()
            ->assertJsonPath('data.job_role.category_name', $category)
            ->assertJsonPath('data.unmapped_skills_count', 0);
        $this->getJson(self::URL)->assertOk()
            ->assertJsonPath('data.0.job_role.category_name', $category);
    }

    public function test_new_terms_are_reused_with_independent_raw_names(): void
    {
        $user = $this->approvedEmployer();
        $this->actingAs($user);
        $payload = $this->validPayload(JobRole::factory()->create(), [
            ['skill_name' => 'MySkill', 'required_level' => 3, 'is_required' => true],
        ], ['job_role_id' => null, 'job_role_name' => 'MyRole', 'action' => 'submit']);
        $first = $this->postJson(self::URL, $payload)->assertCreated()
            ->assertJsonPath('data.unmapped_skills_count', 1)
            ->assertJsonPath('data.job_role.is_available', true)
            ->assertJsonPath('data.job_role.is_mapped', false)
            ->assertJsonPath('data.skills.0.canonical_name', null)
            ->assertJsonPath('data.is_counted_in_stats', false)->json('data');
        $this->assertDatabaseHas('job_roles', ['name' => 'MyRole', 'status' => 'pending', 'requested_by' => $user->id]);
        $this->assertDatabaseHas('skills', ['name' => 'MySkill', 'status' => 'pending', 'requested_by' => $user->id]);
        $payload['job_role_name'] = 'myrole';
        $payload['skills'][0]['skill_name'] = 'myskill';
        $this->postJson(self::URL, $payload)->assertCreated()
            ->assertJsonPath('data.job_role.id', $first['job_role']['id'])
            ->assertJsonPath('data.job_role.name', 'myrole')
            ->assertJsonPath('data.skills.0.skill_id', $first['skills'][0]['skill_id'])
            ->assertJsonPath('data.skills.0.name', 'myskill');
        $this->getJson(self::URL.'/'.$first['id'])->assertOk()
            ->assertJsonPath('data.job_role.name', 'MyRole')
            ->assertJsonPath('data.skills.0.name', 'MySkill');
        $this->assertDatabaseCount('skills', 1);
    }

    public function test_combobox_rejects_conflicting_duplicate_and_blocked_terms_atomically(): void
    {
        $this->actingAs($this->approvedEmployer());
        $role = JobRole::factory()->create();
        $skill = Skill::factory()->create(['name' => 'JS']);
        $item = ['required_level' => 3, 'is_required' => true];
        $payload = $this->validPayload($role, [$item + ['skill_id' => $skill->id]]);
        $this->postJson(self::URL, $payload + ['job_role_name' => 'Other'])->assertUnprocessable();
        $this->postJson(self::URL, array_replace($payload, ['job_role_id' => null]))->assertUnprocessable();
        foreach ([$item, $item + ['skill_id' => $skill->id, 'skill_name' => 'JS'], $item + ['skill_name' => 'js']] as $bad) {
            $invalid = $payload;
            $invalid['skills'][] = $bad;
            $this->postJson(self::URL, $invalid)->assertUnprocessable();
        }

        Skill::factory()->create(['name' => 'Blocked', 'status' => ApprovalStatus::Rejected]);
        Skill::factory()->create(['name' => 'Removed'])->delete();
        foreach (['blocked', 'removed'] as $name) {
            $payload['skills'] = [$item + ['skill_name' => 'Temporary'], $item + ['skill_name' => $name]];
            $this->postJson(self::URL, $payload)->assertUnprocessable()->assertJsonPath('code', 'VALIDATION_ERROR');
            $this->assertDatabaseMissing('skills', ['name' => 'Temporary']);
        }
        $this->assertDatabaseCount('job_postings', 0);
    }

    public function test_guests_non_employers_and_missing_spa_session_are_rejected(): void
    {
        $role = JobRole::factory()->create();
        $payload = $this->validPayload($role);

        $this->postJson(self::URL, $payload)->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
        $this->putJson(self::URL.'/1', $payload)->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->postJson(self::URL, $payload)->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
        $this->actingAs($admin)->putJson(self::URL.'/1', $payload)->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');

        $employer = $this->approvedEmployer();
        $posting = JobPosting::factory()->for($employer->company)->create();

        $this->actingAs($employer)
            ->withHeader('Origin', 'https://outside.invalid')
            ->postJson(self::URL, $payload)
            ->assertStatus(419)
            ->assertJsonPath('code', 'CSRF_MISMATCH');

        $this->actingAs($employer)
            ->withHeader('Origin', 'https://outside.invalid')
            ->putJson(self::URL.'/'.$posting->id, $payload)
            ->assertStatus(419)
            ->assertJsonPath('code', 'CSRF_MISMATCH');
    }

    public function test_save_draft_succeeds_with_zero_skills_and_converts_expires_at_to_bangkok_end_of_day(): void
    {
        $employer = $this->approvedEmployer();
        $role = JobRole::factory()->create();
        $targetDate = now('Asia/Bangkok')->addDays(14)->format('Y-m-d');

        $response = $this->actingAs($employer)
            ->postJson(self::URL, $this->validPayload($role, [], [
                'action' => 'save_draft',
                'expires_at' => $targetDate,
            ]))
            ->assertCreated()
            ->assertJsonPath('message', 'บันทึกฉบับร่างประกาศงานเรียบร้อยแล้ว')
            ->assertJsonPath('data.status.value', JobPostingStatus::Draft->value)
            ->assertJsonPath('data.skills_count', 0)
            ->assertJsonPath('data.skills', [])
            ->assertJsonPath('data.submitted_at', null)
            ->assertJsonPath('data.expires_at', "{$targetDate}T23:59:59+07:00");

        $posting = JobPosting::query()->findOrFail($response->json('data.id'));
        $this->assertSame($employer->company_id, $posting->company_id);
        $this->assertSame($employer->id, $posting->created_by);
    }

    public function test_submit_creates_approved_posting_with_synced_skill_levels_and_salary_combinations(): void
    {
        $employer = $this->approvedEmployer();
        $role = JobRole::factory()->create();
        $requiredSkill = Skill::factory()->create();
        $optionalSkill = Skill::factory()->create();

        $skillsPayload = [
            ['skill_id' => $requiredSkill->id, 'required_level' => 4, 'is_required' => true],
            ['skill_id' => $optionalSkill->id, 'required_level' => 2, 'is_required' => false],
        ];

        $this->actingAs($employer)
            ->postJson(self::URL, $this->validPayload($role, $skillsPayload, [
                'action' => 'submit',
                'salary_min' => null,
                'salary_max' => 50000,
                'expires_at' => null,
            ]))
            ->assertCreated()
            ->assertJsonPath('message', 'สร้างและเผยแพร่ประกาศงานเรียบร้อยแล้ว')
            ->assertJsonPath('data.status.value', JobPostingStatus::Approved->value)
            ->assertJsonPath('data.salary_min', null)
            ->assertJsonPath('data.salary_max', 50000)
            ->assertJsonPath('data.expires_at', null)
            ->assertJsonPath('data.is_expired', false)
            ->assertJsonPath('data.skills_count', 2)
            ->assertJsonPath('data.skills.0.required_level', SkillLevel::Advanced->toArray())
            ->assertJsonPath('data.skills.0.is_required', true)
            ->assertJsonPath('data.skills.1.required_level', SkillLevel::Basic->toArray())
            ->assertJsonPath('data.skills.1.is_required', false);

        $posting = JobPosting::query()->latest('id')->firstOrFail();
        $this->assertNotNull($posting->submitted_at);
        $this->assertDatabaseHas('job_posting_skill', [
            'job_posting_id' => $posting->id,
            'skill_id' => $requiredSkill->id,
            'required_level' => 4,
            'is_required' => 1,
        ]);

        // Negotiable salary (null, null) and min-only (25000, null) are also valid.
        $this->postJson(self::URL, $this->validPayload($role, $skillsPayload, [
            'action' => 'save_draft',
            'salary_min' => null,
            'salary_max' => null,
        ]))->assertCreated();

        $this->postJson(self::URL, $this->validPayload($role, $skillsPayload, [
            'action' => 'save_draft',
            'salary_min' => 25000,
            'salary_max' => null,
        ]))->assertCreated();
    }

    public function test_submit_requires_at_least_one_skill_and_at_least_one_required_skill_with_thai_messages(): void
    {
        $employer = $this->approvedEmployer();
        $role = JobRole::factory()->create();
        $skill = Skill::factory()->create();

        $this->actingAs($employer)
            ->postJson(self::URL, $this->validPayload($role, [], ['action' => 'submit']))
            ->assertUnprocessable()
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonPath('errors.skills.0', 'กรุณาระบุทักษะที่ต้องการอย่างน้อย 1 รายการก่อนเผยแพร่');

        $this->postJson(self::URL, $this->validPayload($role, [
            ['skill_id' => $skill->id, 'required_level' => 3, 'is_required' => false],
        ], ['action' => 'submit']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.skills.0', 'ต้องมีทักษะจำเป็นอย่างน้อย 1 รายการก่อนเผยแพร่');
    }

    public function test_validation_rejects_invalid_fields_duplicates_unapproved_references_and_over_limits_in_thai(): void
    {
        $employer = $this->approvedEmployer();
        $approvedRole = JobRole::factory()->create();
        $rejectedRole = JobRole::factory()->create(['status' => ApprovalStatus::Rejected]);
        $deletedRole = JobRole::factory()->create();
        $deletedRole->delete();

        $approvedSkill = Skill::factory()->create();
        $rejectedSkill = Skill::factory()->create(['status' => ApprovalStatus::Rejected]);
        $deletedSkill = Skill::factory()->create();
        $deletedSkill->delete();

        $invalidResponse = $this->actingAs($employer)
            ->postJson(self::URL, [
                'action' => 'invalid_action',
                'title' => str_repeat('ก', 256),
                'job_role_id' => $rejectedRole->id,
                'description' => str_repeat('ข', 10001),
                'employment_type' => 'freelance',
                'work_mode' => 'metaverse',
                'location' => str_repeat('ค', 256),
                'salary_min' => 50000,
                'salary_max' => 40000,
                'positions' => 1000,
                'expires_at' => now('Asia/Bangkok')->subDay()->format('Y-m-d'),
                'skills' => [
                    ['skill_id' => $approvedSkill->id, 'required_level' => 6, 'is_required' => 'not-bool'],
                    ['skill_id' => $approvedSkill->id, 'required_level' => 3, 'is_required' => true],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'action',
                'title',
                'job_role_id',
                'description',
                'employment_type',
                'work_mode',
                'location',
                'salary_max',
                'positions',
                'expires_at',
                'skills.0.required_level',
                'skills.0.is_required',
                'skills.0.skill_id',
                'skills.1.skill_id',
            ])
            ->assertJsonPath('errors.description.0', 'รายละเอียดงานต้องไม่เกิน 10,000 ตัวอักษร')
            ->assertJsonPath('errors.employment_type.0', 'รูปแบบการจ้างงานไม่ถูกต้อง')
            ->assertJsonPath('errors.work_mode.0', 'รูปแบบสถานที่ทำงานไม่ถูกต้อง')
            ->assertJsonPath('errors.salary_max.0', 'เงินเดือนขั้นสูงต้องไม่น้อยกว่าเงินเดือนขั้นต่ำ')
            ->assertJsonPath('errors.expires_at.0', 'วันปิดรับสมัครต้องเป็นวันนี้หรือวันในอนาคต');

        $errors = $invalidResponse->json('errors');
        $this->assertSame('ไม่สามารถเลือกทักษะซ้ำกันในประกาศเดียวกันได้', $errors['skills.1.skill_id'][0]);
        $this->assertSame('ระดับความเชี่ยวชาญต้องอยู่ระหว่างระดับ 1 ถึง 5', $errors['skills.0.required_level'][0]);
        $this->assertSame('ค่าการระบุทักษะจำเป็นต้องเป็น true หรือ false เท่านั้น', $errors['skills.0.is_required'][0]);

        // Soft-deleted job role and unapproved/deleted skills are rejected.
        $refResponse = $this->postJson(self::URL, $this->validPayload($deletedRole, [
            ['skill_id' => $rejectedSkill->id, 'required_level' => 2, 'is_required' => true],
            ['skill_id' => $deletedSkill->id, 'required_level' => 2, 'is_required' => false],
        ]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.job_role_id.0', 'กลุ่มตำแหน่งงานที่เลือกไม่ถูกต้องหรือยังไม่เปิดใช้งาน');

        $refErrors = $refResponse->json('errors');
        $this->assertSame('ทักษะที่เลือกไม่ถูกต้องหรือยังไม่เปิดใช้งาน', $refErrors['skills.0.skill_id'][0]);
        $this->assertSame('ทักษะที่เลือกไม่ถูกต้องหรือยังไม่เปิดใช้งาน', $refErrors['skills.1.skill_id'][0]);

        // Maximum 15 skills limit applies to both save_draft and submit.
        $sixteenSkills = Skill::factory()->count(16)->create()->map(fn (Skill $s) => [
            'skill_id' => $s->id,
            'required_level' => 3,
            'is_required' => true,
        ])->all();

        $this->postJson(self::URL, $this->validPayload($approvedRole, $sixteenSkills, ['action' => 'save_draft']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.skills.0', 'สามารถระบุทักษะได้ไม่เกิน 15 รายการ');
    }

    public static function companyAuthorizationCases(): array
    {
        return [
            'pending company save_draft forbidden' => [ApprovalStatus::Pending, 'save_draft', 403, 403],
            'pending company submit forbidden' => [ApprovalStatus::Pending, 'submit', 403, 403],
            'rejected company save_draft forbidden' => [ApprovalStatus::Rejected, 'save_draft', 403, 403],
            'rejected company submit forbidden' => [ApprovalStatus::Rejected, 'submit', 403, 403],
        ];
    }

    #[DataProvider('companyAuthorizationCases')]
    public function test_company_status_enforces_create_and_update_permissions(
        ApprovalStatus $companyStatus,
        string $action,
        int $expectedPostStatus,
        int $expectedPutStatus,
    ): void {
        $company = Company::factory()->create(['status' => $companyStatus]);
        $employer = User::factory()->employer($company)->create();
        $existing = JobPosting::factory()->for($company)->create();
        $role = JobRole::factory()->create();
        $skill = Skill::factory()->create();

        $payload = $this->validPayload($role, [
            ['skill_id' => $skill->id, 'required_level' => 3, 'is_required' => true],
        ], ['action' => $action]);

        $postResponse = $this->actingAs($employer)->postJson(self::URL, $payload);
        $postResponse->assertStatus($expectedPostStatus);

        if ($expectedPostStatus === 403) {
            $postResponse->assertJsonPath('code', 'FORBIDDEN');
        }

        $putResponse = $this->actingAs($employer)->putJson(self::URL.'/'.$existing->id, $payload);
        $putResponse->assertStatus($expectedPutStatus);

        if ($expectedPutStatus === 403) {
            $putResponse->assertJsonPath('code', 'FORBIDDEN');
        }
    }

    public function test_put_foreign_or_deleted_posting_returns_404_before_422_and_closed_posting_returns_409(): void
    {
        $employer = $this->approvedEmployer();
        $foreignPosting = JobPosting::factory()->create();
        $deletedPosting = JobPosting::factory()->for($employer->company)->create();
        $deletedPosting->delete();

        $this->actingAs($employer);

        // Empty/invalid payload must still return 404 (not 422) for foreign, deleted, or unknown postings.
        foreach ([$foreignPosting->id, $deletedPosting->id, 999999] as $id) {
            $this->putJson(self::URL.'/'.$id, [])
                ->assertNotFound()
                ->assertJsonPath('code', 'NOT_FOUND');
        }

        $closedPosting = JobPosting::factory()->for($employer->company)->create([
            'status' => JobPostingStatus::Closed,
            'approved_at' => now()->subDays(5),
            'closed_at' => now()->subDay(),
        ]);

        $role = JobRole::factory()->create();

        $this->putJson(self::URL.'/'.$closedPosting->id, $this->validPayload($role))
            ->assertConflict()
            ->assertJsonPath('code', 'CONFLICT');

        $this->putJson(self::URL.'/'.$closedPosting->id, [])
            ->assertConflict()
            ->assertJsonPath('code', 'CONFLICT');
    }

    public function test_put_rejected_and_approved_postings_follow_metadata_state_transitions(): void
    {
        $employer = $this->approvedEmployer();
        $reviewer = User::factory()->admin()->create();
        $role = JobRole::factory()->create();
        $skillA = Skill::factory()->create();
        $skillB = Skill::factory()->create();

        $rejected = JobPosting::factory()->for($employer->company)->create([
            'status' => JobPostingStatus::Rejected,
            'submitted_at' => now()->subDays(2),
            'reviewed_by' => $reviewer->id,
            'rejection_reason' => 'กรุณาระบุช่องทางสมัครงานให้ชัดเจน',
        ]);
        $rejected->skills()->attach($skillA, ['required_level' => 2, 'is_required' => true]);

        // 1. rejected -> draft (save_draft): retains rejection_reason, clears submitted_at & reviewed_by
        $this->actingAs($employer)
            ->putJson(self::URL.'/'.$rejected->id, $this->validPayload($role, [], ['action' => 'save_draft']))
            ->assertOk()
            ->assertJsonPath('message', 'บันทึกเป็นฉบับร่างเรียบร้อยแล้ว')
            ->assertJsonPath('data.status.value', JobPostingStatus::Draft->value)
            ->assertJsonPath('data.rejection_reason', 'กรุณาระบุช่องทางสมัครงานให้ชัดเจน')
            ->assertJsonPath('data.submitted_at', null)
            ->assertJsonPath('data.skills_count', 0);

        $this->assertNull($rejected->fresh()->reviewed_by);

        // 2. draft (formerly rejected) -> draft (save_draft): continues retaining rejection_reason
        $this->putJson(self::URL.'/'.$rejected->id, $this->validPayload($role, [], [
            'action' => 'save_draft',
            'title' => 'Updated Draft Title',
        ]))
            ->assertOk()
            ->assertJsonPath('data.rejection_reason', 'กรุณาระบุช่องทางสมัครงานให้ชัดเจน');

        // 3. draft -> approved (submit): clears rejection_reason and sets submitted_at
        $this->putJson(self::URL.'/'.$rejected->id, $this->validPayload($role, [
            ['skill_id' => $skillB->id, 'required_level' => 5, 'is_required' => true],
        ], ['action' => 'submit']))
            ->assertOk()
            ->assertJsonPath('message', 'อัปเดตและเผยแพร่ประกาศงานเรียบร้อยแล้ว')
            ->assertJsonPath('data.status.value', JobPostingStatus::Approved->value)
            ->assertJsonPath('data.rejection_reason', null)
            ->assertJsonPath('data.skills_count', 1)
            ->assertJsonPath('data.skills.0.skill_id', $skillB->id);

        $this->assertNotNull($rejected->fresh()->submitted_at);
        $this->assertDatabaseMissing('job_posting_skill', [
            'job_posting_id' => $rejected->id,
            'skill_id' => $skillA->id,
        ]);

        // 4. approved -> draft (save_draft): clears submitted_at
        $this->putJson(self::URL.'/'.$rejected->id, $this->validPayload($role, [], ['action' => 'save_draft']))
            ->assertOk()
            ->assertJsonPath('data.status.value', JobPostingStatus::Draft->value)
            ->assertJsonPath('data.submitted_at', null);
    }

    public static function approvedEditActions(): array
    {
        return [
            'approved to approved via submit' => [
                'submit',
                JobPostingStatus::Approved,
                'อัปเดตและเผยแพร่ประกาศงานเรียบร้อยแล้ว',
            ],
            'approved to draft via save_draft' => [
                'save_draft',
                JobPostingStatus::Draft,
                'บันทึกเป็นฉบับร่างเรียบร้อยแล้ว',
            ],
        ];
    }

    #[DataProvider('approvedEditActions')]
    public function test_put_approved_posting_resets_approval_metadata_and_immediately_recalculates_old_role_stats(
        string $action,
        JobPostingStatus $expectedStatus,
        string $expectedMessage,
    ): void {
        $employer = $this->approvedEmployer();
        $reviewer = User::factory()->admin()->create();
        $oldRole = JobRole::factory()->create();
        $newRole = JobRole::factory()->create();
        $skill = Skill::factory()->create();

        $approvedPosting = JobPosting::factory()->for($employer->company)->create([
            'job_role_id' => $oldRole->id,
            'status' => JobPostingStatus::Approved,
            'submitted_at' => now()->subDays(4),
            'approved_at' => now()->subDays(3),
            'reviewed_by' => $reviewer->id,
        ]);
        $approvedPosting->skills()->attach($skill, ['required_level' => 3, 'is_required' => true]);

        // Populate initial monthly stats for the old role.
        app(RecalculateJobRoleStats::class)->execute($oldRole->id);
        $this->assertSame(
            1,
            (int) JobRoleMonthlyStat::query()->where('job_role_id', $oldRole->id)->sum('posting_count'),
        );
        $this->assertSame(
            1,
            (int) JobRoleSkillMonthlyStat::query()->where('job_role_id', $oldRole->id)->sum('posting_count'),
        );

        $this->actingAs($employer)
            ->putJson(self::URL.'/'.$approvedPosting->id, $this->validPayload($newRole, [
                ['skill_id' => $skill->id, 'required_level' => 4, 'is_required' => true],
            ], ['action' => $action]))
            ->assertOk()
            ->assertJsonPath('message', $expectedMessage)
            ->assertJsonPath('data.status.value', $expectedStatus->value)
            ->assertJsonPath('data.approved_at', $action === 'submit' ? $approvedPosting->approved_at->toIso8601String() : null)
            ->assertJsonPath('data.job_role.id', $newRole->id);

        $fresh = $approvedPosting->fresh();
        $this->assertEquals($action === 'submit' ? $approvedPosting->approved_at : null, $fresh->approved_at);
        $this->assertNull($fresh->reviewed_by);
        $this->assertSame($action === 'submit', $fresh->submitted_at !== null);

        // Deferred recalculation for $oldRoleId must have run automatically at end of request.
        $this->assertSame(
            0,
            (int) JobRoleMonthlyStat::query()->where('job_role_id', $oldRole->id)->sum('posting_count'),
        );
        $this->assertSame(
            0,
            (int) JobRoleSkillMonthlyStat::query()->where('job_role_id', $oldRole->id)->sum('posting_count'),
        );
        $this->assertSame(
            $action === 'submit' ? 1 : 0,
            (int) JobRoleMonthlyStat::query()->where('job_role_id', $newRole->id)->sum('posting_count'),
        );
    }

    public function test_put_allows_unchanged_past_expires_at_on_save_draft_but_rejects_changed_past_date_or_submit(): void
    {
        $employer = $this->approvedEmployer();
        $role = JobRole::factory()->create();
        $skill = Skill::factory()->create();

        $pastDate = now('Asia/Bangkok')->subDays(10)->format('Y-m-d');
        $anotherPastDate = now('Asia/Bangkok')->subDays(5)->format('Y-m-d');
        $todayDate = now('Asia/Bangkok')->format('Y-m-d');

        $posting = JobPosting::factory()->for($employer->company)->create([
            'job_role_id' => $role->id,
            'expires_at' => Carbon::createFromFormat('Y-m-d', $pastDate, 'Asia/Bangkok')
                ->endOfDay()
                ->startOfSecond(),
        ]);

        $skillsPayload = [
            ['skill_id' => $skill->id, 'required_level' => 3, 'is_required' => true],
        ];

        $this->actingAs($employer);

        // 1. save_draft keeping the same past date passes.
        $this->putJson(self::URL.'/'.$posting->id, $this->validPayload($role, $skillsPayload, [
            'action' => 'save_draft',
            'title' => 'Draft With Existing Expired Date',
            'expires_at' => $pastDate,
        ]))
            ->assertOk()
            ->assertJsonPath('data.title', 'Draft With Existing Expired Date')
            ->assertJsonPath('data.expires_at', "{$pastDate}T23:59:59+07:00")
            ->assertJsonPath('data.is_expired', true);

        // 2. save_draft changing expires_at to a different past date fails 422.
        $this->putJson(self::URL.'/'.$posting->id, $this->validPayload($role, $skillsPayload, [
            'action' => 'save_draft',
            'expires_at' => $anotherPastDate,
        ]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.expires_at.0', 'วันปิดรับสมัครต้องเป็นวันนี้หรือวันในอนาคต');

        // 3. submit keeping the same past date fails 422.
        $this->putJson(self::URL.'/'.$posting->id, $this->validPayload($role, $skillsPayload, [
            'action' => 'submit',
            'expires_at' => $pastDate,
        ]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.expires_at.0', 'วันปิดรับสมัครต้องเป็นวันนี้หรือวันในอนาคต');

        // 4. submit updating expires_at to today succeeds.
        $this->putJson(self::URL.'/'.$posting->id, $this->validPayload($role, $skillsPayload, [
            'action' => 'submit',
            'expires_at' => $todayDate,
        ]))
            ->assertOk()
            ->assertJsonPath('data.status.value', JobPostingStatus::Approved->value)
            ->assertJsonPath('data.expires_at', "{$todayDate}T23:59:59+07:00")
            ->assertJsonPath('data.is_expired', false);
    }
}
