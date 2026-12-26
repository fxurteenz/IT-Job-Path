<?php

namespace App\Http\Resources\V1\Admin;

use App\Models\JobPosting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin JobPosting */
final class AdminJobPostingModerationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->toArray(),
            'is_counted_in_stats' => (bool) $this->is_counted_in_stats,
            'rejection_reason' => $this->rejection_reason,
        ];
    }
}
