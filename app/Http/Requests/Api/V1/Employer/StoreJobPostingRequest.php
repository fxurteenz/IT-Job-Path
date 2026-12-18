<?php

namespace App\Http\Requests\Api\V1\Employer;

use App\Http\Requests\Api\V1\Employer\Concerns\ValidatesJobPostingPayload;
use App\Models\JobPosting;
use Illuminate\Foundation\Http\FormRequest;

final class StoreJobPostingRequest extends FormRequest
{
    use ValidatesJobPostingPayload;

    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        if ($this->input('action') === 'submit') {
            return $user->can('submit', JobPosting::class);
        }

        return $user->can('create', JobPosting::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->baseRules(),
            'expires_at' => ['nullable', 'bail', 'string', 'date_format:Y-m-d', 'after_or_equal:today'],
        ];
    }
}
