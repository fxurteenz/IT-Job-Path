<?php

namespace App\Http\Controllers\Api\V1\Employer;

use App\Actions\Employer\FindEmployerJobPosting;
use App\Actions\Employer\ListEmployerJobPostings;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Employer\ListJobPostingsRequest;
use App\Http\Resources\V1\Employer\EmployerJobPostingDetailResource;
use App\Http\Resources\V1\Employer\EmployerJobPostingSummaryResource;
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
}
