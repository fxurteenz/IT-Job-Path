<?php

namespace App\Http\Resources\V1\Admin;

use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class AdminCompanyModerationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        if (is_array($this->resource) && isset($this->resource['company'])) {
            /** @var Company $company */
            $company = $this->resource['company'];

            return [
                'company' => $this->companyPayload($company),
                'unpublished_postings_count' => (int) $this->resource['unpublished_postings_count'],
            ];
        }

        /** @var Company $company */
        $company = $this->resource;

        return $this->companyPayload($company);
    }

    /**
     * @return array<string, mixed>
     */
    private function companyPayload(Company $company): array
    {
        return [
            'id' => $company->id,
            'status' => $company->status->toArray(),
            'rejection_reason' => $company->rejection_reason,
            'reviewed_at' => $company->reviewed_at?->toIso8601String(),
        ];
    }
}
