<?php

namespace App\Http\Resources\V1\Admin;

use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Company */
final class AdminCompanyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $contact = $this->users->first();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'contact_name' => $contact?->name,
            'contact_email' => $contact?->email,
            'contact_phone' => $this->contact_phone,
            'website' => $this->website,
            'status' => $this->status->toArray(),
            'published_postings_count' => (int) $this->published_postings_count,
            'total_postings_count' => (int) $this->total_postings_count,
            'rejection_reason' => $this->rejection_reason,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
