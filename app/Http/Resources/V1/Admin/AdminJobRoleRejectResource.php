<?php

namespace App\Http\Resources\V1\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class AdminJobRoleRejectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource;
    }
}
