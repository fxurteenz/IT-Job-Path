<?php

namespace App\Http\Resources\V1\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class AdminUnmappedJobRoleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'postings_count' => $this->job_postings_count,
            'requested_by' => $this->requester ? ['user_name' => $this->requester->name,
                'company_name' => $this->requester->company?->name] : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
