<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['job_role_id', 'period', 'posting_count'])]
class JobRoleMonthlyStat extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period' => 'date:Y-m-d',
            'posting_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<JobRole, $this>
     */
    public function jobRole(): BelongsTo
    {
        return $this->belongsTo(JobRole::class);
    }
}
