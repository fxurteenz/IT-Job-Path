<?php

namespace App\Http\Resources\V1\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class StatsRecalculateResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'scope' => $this->resource['scope'],
            'job_role_id' => $this->resource['job_role_id'],
            'recalculated_at' => $this->resource['recalculated_at'],
        ];
    }
}
