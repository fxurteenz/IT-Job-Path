<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Enums\EmploymentType;
use App\Enums\JobPostingStatus;
use App\Enums\WorkMode;
use Database\Factories\JobPostingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\Builder as QueryBuilder;

#[Fillable([
    'company_id',
    'job_role_id',
    'raw_job_role_name',
    'created_by',
    'title',
    'description',
    'employment_type',
    'work_mode',
    'location',
    'salary_min',
    'salary_max',
    'positions',
    'status',
    'submitted_at',
    'approved_at',
    'reviewed_by',
    'rejection_reason',
    'closed_at',
    'expires_at',
])]
class JobPosting extends Model
{
    /** @use HasFactory<JobPostingFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'employment_type' => EmploymentType::class,
            'work_mode' => WorkMode::class,
            'status' => JobPostingStatus::class,
            'salary_min' => 'integer',
            'salary_max' => 'integer',
            'positions' => 'integer',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'closed_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<JobRole, $this>
     */
    public function jobRole(): BelongsTo
    {
        return $this->belongsTo(JobRole::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return BelongsToMany<Skill, $this>
     */
    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'job_posting_skill')
            ->withPivot(['raw_skill_name', 'required_level', 'is_required'])
            ->withTimestamps();
    }

    /**
     * Currently active & publicly visible job postings from active companies.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', JobPostingStatus::Approved)
            ->whereHas('company', fn (Builder $company) => $company->where('status', ApprovalStatus::Approved))
            ->where(function (Builder $q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }

    /**
     * Job postings eligible for skill demand analytics:
     * 1) approved or closed with approved_at present
     * 2) company is approved (not suspended)
     * 3) jobRole is mapped to an active canonical role
     * 4) has at least 1 skill and every attached skill is mapped to an active canonical skill
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeCountedInStats(Builder $query): Builder
    {
        return $query
            ->whereIn('status', [JobPostingStatus::Approved, JobPostingStatus::Closed])
            ->whereNotNull('approved_at')
            ->whereHas('company', fn (Builder $company) => $company->where('status', ApprovalStatus::Approved))
            ->whereHas('jobRole', function (Builder $roleQuery): void {
                $roleQuery
                    ->where('status', ApprovalStatus::Approved)
                    ->where(function (Builder $canonicalCheck): void {
                        $canonicalCheck
                            ->whereNull('canonical_id')
                            ->orWhereHas(
                                'canonical',
                                fn (Builder $parent) => $parent->where('status', ApprovalStatus::Approved),
                            );
                    });
            })
            ->whereExists(function (QueryBuilder $sub): void {
                $sub->selectRaw('1')
                    ->from('job_posting_skill')
                    ->whereColumn('job_posting_skill.job_posting_id', 'job_postings.id');
            })
            ->whereNotExists(function (QueryBuilder $sub): void {
                $sub->selectRaw('1')
                    ->from('job_posting_skill')
                    ->join('skills as s', 's.id', '=', 'job_posting_skill.skill_id')
                    ->leftJoin('skills as cs', 'cs.id', '=', 's.canonical_id')
                    ->whereColumn('job_posting_skill.job_posting_id', 'job_postings.id')
                    ->where(function (QueryBuilder $invalid): void {
                        $invalid
                            ->whereNotNull('s.deleted_at')
                            ->orWhere('s.status', '!=', ApprovalStatus::Approved->value)
                            ->orWhere(function (QueryBuilder $aliasInvalid): void {
                                $aliasInvalid
                                    ->whereNotNull('s.canonical_id')
                                    ->where(function (QueryBuilder $parentInvalid): void {
                                        $parentInvalid
                                            ->whereNull('cs.id')
                                            ->orWhereNotNull('cs.deleted_at')
                                            ->orWhere('cs.status', '!=', ApprovalStatus::Approved->value);
                                    });
                            });
                    });
            });
    }
}
