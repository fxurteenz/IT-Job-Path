<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'job_role_id',
    'skill_id',
    'period',
    'posting_count',
    'level_1_count',
    'level_2_count',
    'level_3_count',
    'level_4_count',
    'level_5_count',
])]
class JobRoleSkillMonthlyStat extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period' => 'date:Y-m-d',
            'posting_count' => 'integer',
            'level_1_count' => 'integer',
            'level_2_count' => 'integer',
            'level_3_count' => 'integer',
            'level_4_count' => 'integer',
            'level_5_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<JobRole, $this>
     */
    public function jobRole(): BelongsTo
    {
        return $this->belongsTo(JobRole::class);
    }

    /**
     * @return BelongsTo<Skill, $this>
     */
    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }
}
