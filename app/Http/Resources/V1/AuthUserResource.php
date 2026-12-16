<?php

namespace App\Http\Resources\V1;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
final class AuthUserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $company = $this->isEmployer() ? $this->company : null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role->toArray(),
            'company' => $company ? [
                'id' => $company->id,
                'name' => $company->name,
                'slug' => $company->slug,
                'status' => $company->status->toArray(),
                'rejection_reason' => $company->rejection_reason,
            ] : null,
        ];
    }
}
