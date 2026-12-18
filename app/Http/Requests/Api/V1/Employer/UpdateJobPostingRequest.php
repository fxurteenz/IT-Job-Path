<?php

namespace App\Http\Requests\Api\V1\Employer;

use App\Enums\JobPostingStatus;
use App\Http\Requests\Api\V1\Employer\Concerns\ValidatesJobPostingPayload;
use App\Models\JobPosting;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateJobPostingRequest extends FormRequest
{
    use ValidatesJobPostingPayload;

    private ?JobPosting $targetPosting = null;

    public function jobPosting(): JobPosting
    {
        return $this->targetPosting ??= JobPosting::query()
            ->where('company_id', $this->user()?->company_id)
            ->findOrFail((string) $this->route('jobPosting'));
    }

    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        $posting = $this->jobPosting();

        $allowed = $this->input('action') === 'submit'
            ? $user->can('submit', $posting)
            : $user->can('update', $posting);

        if (! $allowed) {
            return false;
        }

        if ($posting->status === JobPostingStatus::Closed) {
            abort(409, 'ประกาศงานที่ปิดรับสมัครแล้วไม่สามารถแก้ไขได้');
        }

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $expiresAtRules = ['nullable', 'bail', 'string', 'date_format:Y-m-d'];

        if ($this->shouldEnforceFutureExpirationDate()) {
            $expiresAtRules[] = 'after_or_equal:today';
        }

        return [
            ...$this->baseRules(),
            'expires_at' => $expiresAtRules,
        ];
    }

    private function shouldEnforceFutureExpirationDate(): bool
    {
        if ($this->input('action') === 'submit') {
            return true;
        }

        $existingDate = $this->jobPosting()->expires_at?->copy()->timezone('Asia/Bangkok')->format('Y-m-d');
        $incomingDate = $this->input('expires_at');

        return ! (is_string($incomingDate) && $existingDate !== null && $incomingDate === $existingDate);
    }
}
