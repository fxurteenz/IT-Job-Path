<?php

namespace App\Http\Resources\V1\Admin;

use App\Models\Company;
use App\Models\JobPosting;
use App\Models\JobRole;
use App\Models\Skill;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class AdminOverviewResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'queues' => $this->resource['queues'],
            'totals' => $this->resource['totals'],
            'recent_unmapped_skills' => $this->resource['recent_unmapped_skills']->map($this->term(...)),
            'recent_unmapped_job_roles' => $this->resource['recent_unmapped_job_roles']->map($this->term(...)),
            'recent_companies' => $this->resource['recent_companies']->map(fn (Company $company) => [
                'id' => $company->id,
                'name' => $company->name,
                'contact_email' => $company->users->first()?->email,
                'status' => $company->status->toArray(),
                'published_postings_count' => (int) $company->published_postings_count,
                'created_at' => $company->created_at?->toIso8601String(),
            ]),
            'recent_job_postings' => $this->resource['recent_job_postings']->map(function (JobPosting $posting) use ($request) {
                $item = (new AdminJobPostingResource($posting))->resolve($request);

                return [
                    'id' => $item['id'],
                    'title' => $item['title'],
                    'company_name' => $item['company']['name'],
                    'job_role_name' => $item['job_role']['canonical_name'] ?? $item['job_role']['display_name'],
                    'status' => $item['status'],
                    'is_counted_in_stats' => $item['is_counted_in_stats'],
                    'approved_at' => $item['approved_at'],
                ];
            }),
        ];
    }

    private function term(Skill|JobRole $term): array
    {
        return [
            'id' => $term->id,
            'name' => $term->name,
            'postings_count' => (int) $term->postings_count,
            'requested_by_company' => $term->requester?->company?->name,
            'created_at' => $term->created_at?->toIso8601String(),
        ];
    }
}
