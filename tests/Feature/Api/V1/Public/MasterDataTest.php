<?php

namespace Tests\Feature\Api\V1\Public;

use App\Enums\ApprovalStatus;
use App\Enums\JobPostingStatus;
use App\Enums\SkillLevel;
use App\Models\JobPosting;
use App\Models\JobRole;
use App\Models\JobRoleCategory;
use App\Models\Skill;
use App\Models\SkillCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_roles_filter_by_category_and_name_and_count_only_eligible_postings(): void
    {
        $category = JobRoleCategory::factory()->create(['slug' => 'it-digital']);
        $roles = JobRole::factory()->for($category, 'category');
        $role = $roles->create(['name' => 'Backend Developer']);
        $roles->create(['name' => 'Designer']);
        $roles->create(['name' => 'Backend Lead', 'status' => ApprovalStatus::Pending]);
        $roles->create(['name' => 'Backend Junior'])->delete();
        JobRole::factory()->create(['name' => 'Backend Engineer']);

        $skill = Skill::factory()->create();
        $jobs = JobPosting::factory()->for($role);
        $jobs->create()->skills()->attach($skill, ['required_level' => 3, 'is_required' => true]);
        $jobs->approved()->create()->skills()->attach($skill, ['required_level' => 3, 'is_required' => true]);
        $jobs->approved()->create(['status' => JobPostingStatus::Closed])
            ->skills()->attach($skill, ['required_level' => 4, 'is_required' => true]);
        $deletedJob = $jobs->approved()->create();
        $deletedJob->skills()->attach($skill, ['required_level' => 3, 'is_required' => true]);
        $deletedJob->delete();

        // Approved posting with zero skills or an unmapped pending skill must not be counted.
        $jobs->approved()->create();
        $unmappedSkill = Skill::factory()->pending()->create(['skill_category_id' => null]);
        $jobs->approved()->create()->skills()->attach($unmappedSkill, ['required_level' => 3, 'is_required' => true]);

        $this->getJson('/api/v1/public/job-roles?category=it-digital&q=Backend')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $role->id)
            ->assertJsonPath('data.0.category.slug', 'it-digital')
            ->assertJsonPath('data.0.total_approved_postings', 2);
    }

    public function test_skills_are_ordered_and_include_all_levels_with_custom_descriptions(): void
    {
        $first = SkillCategory::factory()->create(['sort_order' => 1, 'slug' => 'digital']);
        $last = SkillCategory::factory()->create(['sort_order' => 2]);
        Skill::factory()->for($last, 'category')->create(['name' => 'API', 'description' => 'match']);
        $skills = Skill::factory()->for($first, 'category');
        $skills->create(['name' => 'SQL', 'description' => null]);
        $skill = $skills->create(['name' => 'PHP', 'description' => 'match']);
        $skill->levelDescriptions()->create(['level' => SkillLevel::Basic, 'description' => 'เขียนฟังก์ชันได้']);
        $skills->create(['status' => ApprovalStatus::Rejected, 'description' => 'match']);
        $skills->create(['description' => 'match'])->delete();

        $response = $this->getJson('/api/v1/public/skills')->assertOk()->assertJsonMissingPath('meta');
        $this->assertSame(['PHP', 'SQL', 'API'], array_column($response->json('data'), 'name'));

        $this->getJson('/api/v1/public/skills?category=digital&q=match')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $skill->id)
            ->assertJsonPath('data.0.category.sort_order', 1)
            ->assertJsonPath('data.0.level_descriptions', [
                1 => SkillLevel::Awareness->label(),
                2 => 'เขียนฟังก์ชันได้',
                3 => SkillLevel::Intermediate->label(),
                4 => SkillLevel::Advanced->label(),
                5 => SkillLevel::Expert->label(),
            ]);
    }

    public function test_invalid_search_parameters_return_thai_validation_messages(): void
    {
        $this->getJson('/api/v1/public/skills?q[]=test')->assertUnprocessable()
            ->assertJsonPath('errors.q.0', 'คำค้นต้องเป็นข้อความ');
    }
}
