<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class JobRoleSkillSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $jobRole = $this->resource['job_role'];

        return [
            'job_role' => [
                'id' => $jobRole->id,
                'name' => $jobRole->name,
                'slug' => $jobRole->slug,
            ],
            'period' => $this->resource['period'],
            'total_postings' => $this->resource['total_postings'],
            'skills' => $this->resource['skills'],
        ];
    }
}
