<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use Database\Factories\JobRoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\Builder as QueryBuilder;

#[Fillable([
    'job_role_category_id',
    'canonical_id',
    'name',
    'slug',
    'description',
    'status',
    'requested_by',
    'reviewed_by',
    'reviewed_at',
    'rejection_reason',
])]
class JobRole extends Model
{
    /** @use HasFactory<JobRoleFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ApprovalStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<JobRoleCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(JobRoleCategory::class, 'job_role_category_id');
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function canonical(): BelongsTo
    {
        return $this->belongsTo(self::class, 'canonical_id');
    }

    /**
     * @return HasMany<self, $this>
     */
    public function keywords(): HasMany
    {
        return $this->hasMany(self::class, 'canonical_id');
    }

    /**
     * @return HasMany<JobPosting, $this>
     */
    public function jobPostings(): HasMany
    {
        return $this->hasMany(JobPosting::class);
    }

    /**
     * @return HasMany<JobRoleMonthlyStat, $this>
     */
    public function monthlyStats(): HasMany
    {
        return $this->hasMany(JobRoleMonthlyStat::class);
    }

    /**
     * @return HasMany<JobRoleSkillMonthlyStat, $this>
     */
    public function skillMonthlyStats(): HasMany
    {
        return $this->hasMany(JobRoleSkillMonthlyStat::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', ApprovalStatus::Approved);
    }

    /**
     * Canonical master items only (`status = approved` and `canonical_id IS NULL`).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeCanonical(Builder $query): Builder
    {
        return $query
            ->where('status', ApprovalStatus::Approved)
            ->whereNull('canonical_id');
    }

    /**
     * Approved keyword/synonym items mapped to a canonical job role.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeMappedKeyword(Builder $query): Builder
    {
        return $query
            ->where('status', ApprovalStatus::Approved)
            ->whereNotNull('canonical_id');
    }

    /**
     * Newly typed terms awaiting Admin canonical grouping.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeUnmapped(Builder $query): Builder
    {
        return $query
            ->where('status', ApprovalStatus::Pending)
            ->whereNull('canonical_id');
    }

    /**
     * Select `total_approved_postings` summing counted postings across both the canonical role
     * and all active mapped keyword roles pointing to it.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeWithTotalApprovedPostings(Builder $query): Builder
    {
        return $query
            ->select('job_roles.*')
            ->selectSub(
                JobPosting::query()
                    ->countedInStats()
                    ->selectRaw('COUNT(*)')
                    ->where(function (Builder $postingQuery): void {
                        $postingQuery
                            ->whereColumn('job_postings.job_role_id', 'job_roles.id')
                            ->orWhereExists(function (QueryBuilder $kwSub): void {
                                $kwSub->selectRaw('1')
                                    ->from('job_roles as kw_roles')
                                    ->whereColumn('kw_roles.id', 'job_postings.job_role_id')
                                    ->whereColumn('kw_roles.canonical_id', 'job_roles.id')
                                    ->whereNull('kw_roles.deleted_at')
                                    ->where('kw_roles.status', ApprovalStatus::Approved->value);
                            });
                    }),
                'total_approved_postings',
            );
    }

    public function effectiveCanonicalId(): int
    {
        return (int) ($this->canonical_id ?? $this->id);
    }
}
