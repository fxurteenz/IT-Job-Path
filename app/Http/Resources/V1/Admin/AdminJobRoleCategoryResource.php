<?php

namespace App\Http\Resources\V1\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class AdminJobRoleCategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->only(['id', 'name', 'slug', 'sort_order', 'canonical_job_roles_count']);
    }
}
