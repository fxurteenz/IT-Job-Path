<?php

namespace App\Http\Resources\V1\Admin;

use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Company */
final class AdminCompanyDetailResource extends JsonResource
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
            'tax_id' => $this->tax_id,
            'description' => $this->description,
            'website' => $this->website,
            'contact_phone' => $this->contact_phone,
            'contact_user' => $contact !== null ? [
                'id' => $contact->id,
                'name' => $contact->name,
                'email' => $contact->email,
            ] : null,
            'status' => $this->status->toArray(),
            'postings_summary' => [
                'published_postings_count' => (int) $this->published_postings_count,
                'closed_postings_count' => (int) $this->closed_postings_count,
                'rejected_postings_count' => (int) $this->rejected_postings_count,
            ],
            'rejection_reason' => $this->rejection_reason,
            'reviewed_by_name' => $this->reviewer?->name,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
