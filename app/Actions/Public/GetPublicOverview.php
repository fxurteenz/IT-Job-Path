<?php

namespace App\Actions\Public;

use App\Models\Company;
use App\Models\JobPosting;
use App\Models\JobRole;
use App\Models\Skill;
use Illuminate\Support\Facades\Cache;

final class GetPublicOverview
{
    private const CACHE_KEY = 'public_overview';

    private const CACHE_TTL_SECONDS = 300;

    /**
     * @return array{
     *     counts: array{
     *         published_postings: int,
     *         approved_companies: int,
     *         approved_job_roles: int,
     *         approved_skills: int
     *     },
     *     top_job_roles: array<int, array<string, mixed>>
     * }
     */
    public function execute(): array
    {
        return Cache::remember(
            self::CACHE_KEY,
            self::CACHE_TTL_SECONDS,
            function (): array {
                $topRoles = JobRole::query()
                    ->canonical()
                    ->withTotalApprovedPostings()
                    ->with('category')
                    ->orderByDesc('total_approved_postings')
                    ->orderBy('job_roles.name')
                    ->orderBy('job_roles.id')
                    ->limit(6)
                    ->get()
                    ->map(fn (JobRole $role): array => [
                        'id' => $role->id,
                        'name' => $role->name,
                        'slug' => $role->slug,
                        'description' => $role->description,
                        'category' => $role->category->only(['id', 'name', 'slug']),
                        'total_approved_postings' => (int) $role->total_approved_postings,
                    ])
                    ->values()
                    ->all();

                return [
                    'counts' => [
                        'published_postings' => JobPosting::query()->published()->count(),
                        'approved_companies' => Company::query()->approved()->count(),
                        'approved_job_roles' => JobRole::query()->canonical()->count(),
                        'approved_skills' => Skill::query()->canonical()->count(),
                    ],
                    'top_job_roles' => $topRoles,
                ];
            },
        );
    }
}
