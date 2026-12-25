<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use Database\Factories\SkillFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'skill_category_id',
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
class Skill extends Model
{
    /** @use HasFactory<SkillFactory> */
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
     * @return BelongsTo<SkillCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(SkillCategory::class, 'skill_category_id');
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
     * @return HasMany<SkillLevelDescription, $this>
     */
    public function levelDescriptions(): HasMany
    {
        return $this->hasMany(SkillLevelDescription::class)->orderBy('level');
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
     * @return BelongsToMany<JobPosting, $this>
     */
    public function jobPostings(): BelongsToMany
    {
        return $this->belongsToMany(JobPosting::class, 'job_posting_skill')
            ->withPivot(['raw_skill_name', 'required_level', 'is_required'])
            ->withTimestamps();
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
     * Approved keyword/synonym items mapped to a canonical skill.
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

    public function effectiveCanonicalId(): int
    {
        return (int) ($this->canonical_id ?? $this->id);
    }
}
