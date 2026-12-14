<?php

namespace Database\Factories;

use App\Enums\ApprovalStatus;
use App\Models\JobRole;
use App\Models\JobRoleCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<JobRole>
 */
class JobRoleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->jobTitle().' '.Str::upper(Str::random(3));

        return [
            'job_role_category_id' => JobRoleCategory::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->sentence(),
            'status' => ApprovalStatus::Approved,
            'requested_by' => null,
            'reviewed_by' => null,
            'reviewed_at' => now(),
            'rejection_reason' => null,
        ];
    }
}
