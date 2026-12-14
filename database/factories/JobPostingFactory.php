<?php

namespace Database\Factories;

use App\Enums\EmploymentType;
use App\Enums\JobPostingStatus;
use App\Enums\WorkMode;
use App\Models\Company;
use App\Models\JobPosting;
use App\Models\JobRole;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobPosting>
 */
class JobPostingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory()->approved(),
            'job_role_id' => JobRole::factory(),
            'created_by' => null,
            'title' => fake()->jobTitle(),
            'description' => fake()->paragraphs(3, true),
            'employment_type' => EmploymentType::FullTime,
            'work_mode' => WorkMode::Hybrid,
            'location' => 'กรุงเทพมหานคร',
            'salary_min' => 25000,
            'salary_max' => 45000,
            'positions' => 2,
            'status' => JobPostingStatus::Draft,
            'submitted_at' => null,
            'approved_at' => null,
            'reviewed_by' => null,
            'rejection_reason' => null,
            'closed_at' => null,
            'expires_at' => null,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => JobPostingStatus::Approved,
            'submitted_at' => now()->subDay(),
            'approved_at' => now(),
        ]);
    }
}
