<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Admin\FindAdminJobPosting;
use App\Actions\Admin\ListAdminJobPostings;
use App\Actions\Admin\RejectAdminJobPosting;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\ListAdminJobPostingsRequest;
use App\Http\Requests\V1\Admin\RejectReasonRequest;
use App\Http\Resources\V1\Admin\AdminJobPostingDetailResource;
use App\Http\Resources\V1\Admin\AdminJobPostingModerationResource;
use App\Http\Resources\V1\Admin\AdminJobPostingResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

final class JobPostingController extends Controller
{
    public function index(
        ListAdminJobPostingsRequest $request,
        ListAdminJobPostings $listAdminJobPostings,
    ): JsonResponse {
        $result = $listAdminJobPostings->execute($request->validated());

        return ApiResponse::paginated(
            paginator: $result['postings'],
            resourceClass: AdminJobPostingResource::class,
            extraMeta: ['status_counts' => $result['status_counts']],
        );
    }

    public function show(
        int $jobPosting,
        FindAdminJobPosting $findAdminJobPosting,
    ): JsonResponse {
        return ApiResponse::success(
            new AdminJobPostingDetailResource($findAdminJobPosting->execute($jobPosting)),
        );
    }

    public function reject(
        int $jobPosting,
        RejectReasonRequest $request,
        RejectAdminJobPosting $rejectAdminJobPosting,
    ): JsonResponse {
        $posting = $rejectAdminJobPosting->execute(
            admin: $request->user(),
            jobPostingId: $jobPosting,
            reason: (string) $request->validated('rejection_reason'),
        );

        return ApiResponse::success(
            data: new AdminJobPostingModerationResource($posting),
            message: 'ถอดถอนประกาศงานและตัดออกจากสถิติเรียบร้อยแล้ว',
        );
    }
}
