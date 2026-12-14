<?php

namespace Database\Factories;

use App\Enums\ApprovalStatus;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'tax_id' => fake()->numerify('#############'),
            'description' => fake()->paragraph(),
            'website' => fake()->url(),
            'logo_path' => null,
            'contact_phone' => fake()->numerify('02-###-####'),
            'status' => ApprovalStatus::Pending,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'rejection_reason' => null,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ApprovalStatus::Approved,
            'reviewed_at' => now(),
        ]);
    }
}
