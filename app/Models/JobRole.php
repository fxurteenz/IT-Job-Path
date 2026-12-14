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

#[Fillable([
    'job_role_category_id',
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
}
