<?php

namespace Database\Factories;

use App\Enums\ApprovalStatus;
use App\Models\Skill;
use App\Models\SkillCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Skill>
 */
class SkillFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->words(2, true)).' '.Str::upper(Str::random(3));

        return [
            'skill_category_id' => SkillCategory::factory(),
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

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ApprovalStatus::Pending,
            'reviewed_at' => null,
        ]);
    }
}
