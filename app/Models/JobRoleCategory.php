<?php

namespace App\Models;

use Database\Factories\JobRoleCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'sort_order'])]
class JobRoleCategory extends Model
{
    /** @use HasFactory<JobRoleCategoryFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<JobRole, $this>
     */
    public function jobRoles(): HasMany
    {
        return $this->hasMany(JobRole::class);
    }
}
