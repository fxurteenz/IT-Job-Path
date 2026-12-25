<?php

namespace App\Http\Controllers\Api\V1\Employer;

use App\Actions\Employer\CreateJobPosting;
use App\Actions\Employer\FindEmployerJobPosting;
use App\Actions\Employer\ListEmployerJobPostings;
use App\Actions\Employer\UpdateJobPosting;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Employer\StoreJobPostingRequest;
use App\Http\Requests\Api\V1\Employer\UpdateJobPostingRequest;
use App\Http\Requests\V1\Employer\ListJobPostingsRequest;
use App\Http\Resources\V1\Employer\EmployerJobPostingDetailResource;
use App\Http\Resources\V1\Employer\EmployerJobPostingSummaryResource;
use App\Models\JobPosting;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class JobPostingController extends Controller
{
    public function index(ListJobPostingsRequest $request, ListEmployerJobPostings $action): JsonResponse
    {
        $result = $action->execute($request->user(), $request->validated());

        return ApiResponse::paginated(
            $result['postings'],
            EmployerJobPostingSummaryResource::class,
            ['status_counts' => $result['status_counts']],
        );
    }

    public function show(Request $request, FindEmployerJobPosting $action, string $jobPosting): JsonResponse
    {
        $posting = $action->execute($request->user(), $jobPosting);
        Gate::authorize('view', $posting);

        return ApiResponse::success(new EmployerJobPostingDetailResource($posting));
    }

    public function store(StoreJobPostingRequest $request, CreateJobPosting $action): JsonResponse
    {
        $validated = $request->validated();
        $isSubmit = $validated['action'] === 'submit';

        Gate::authorize($isSubmit ? 'submit' : 'create', JobPosting::class);

        $posting = $action->execute($request->user(), $validated);
        $message = $isSubmit
            ? 'สร้างและเผยแพร่ประกาศงานเรียบร้อยแล้ว'
            : 'บันทึกฉบับร่างประกาศงานเรียบร้อยแล้ว';

        return ApiResponse::created(new EmployerJobPostingDetailResource($posting), $message);
    }

    public function update(UpdateJobPostingRequest $request, UpdateJobPosting $action, string $jobPosting): JsonResponse
    {
        $validated = $request->validated();
        $isSubmit = $validated['action'] === 'submit';
        $target = $request->jobPosting();

        Gate::authorize($isSubmit ? 'submit' : 'update', $target);

        $posting = $action->execute($request->user(), $target, $validated);
        $message = $isSubmit
            ? 'อัปเดตและเผยแพร่ประกาศงานเรียบร้อยแล้ว'
            : 'บันทึกเป็นฉบับร่างเรียบร้อยแล้ว';

        return ApiResponse::success(new EmployerJobPostingDetailResource($posting), $message);
    }
}
