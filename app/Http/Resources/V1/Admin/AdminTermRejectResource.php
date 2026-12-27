<?php

namespace App\Http\Resources\V1\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class AdminTermRejectResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $payload = [
            'id' => (int) $this->resource['id'],
        ];

        if (array_key_exists('detached_postings_count', $this->resource)) {
            $payload['detached_postings_count'] = (int) $this->resource['detached_postings_count'];
        }

        if (array_key_exists('unpublished_postings_count', $this->resource)) {
            $payload['unpublished_postings_count'] = (int) $this->resource['unpublished_postings_count'];
        }

        return $payload;
    }
}
