<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Admin\FindAdminCompany;
use App\Actions\Admin\ListCompanies;
use App\Actions\Admin\RestoreCompany;
use App\Actions\Admin\SuspendCompany;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\ListAdminCompaniesRequest;
use App\Http\Requests\V1\Admin\RejectReasonRequest;
use App\Http\Resources\V1\Admin\AdminCompanyDetailResource;
use App\Http\Resources\V1\Admin\AdminCompanyModerationResource;
use App\Http\Resources\V1\Admin\AdminCompanyResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class CompanyController extends Controller
{
    public function index(
        ListAdminCompaniesRequest $request,
        ListCompanies $listCompanies,
    ): JsonResponse {
        $result = $listCompanies->execute($request->validated());

        return ApiResponse::paginated(
            paginator: $result['companies'],
            resourceClass: AdminCompanyResource::class,
            extraMeta: ['status_counts' => $result['status_counts']],
        );
    }

    public function show(
        int $company,
        FindAdminCompany $findAdminCompany,
    ): JsonResponse {
        return ApiResponse::success(
            new AdminCompanyDetailResource($findAdminCompany->execute($company)),
        );
    }

    public function suspend(
        int $company,
        RejectReasonRequest $request,
        SuspendCompany $suspendCompany,
    ): JsonResponse {
        $result = $suspendCompany->execute(
            admin: $request->user(),
            companyId: $company,
            reason: (string) $request->validated('rejection_reason'),
        );

        $count = $result['unpublished_postings_count'];

        return ApiResponse::success(
            data: new AdminCompanyModerationResource($result),
            message: "ระงับการใช้งานบริษัทและถอดถอนประกาศงานที่เผยแพร่อยู่ {$count} รายการเรียบร้อยแล้ว",
        );
    }

    public function restore(
        int $company,
        Request $request,
        RestoreCompany $restoreCompany,
    ): JsonResponse {
        $restored = $restoreCompany->execute(
            admin: $request->user(),
            companyId: $company,
        );

        return ApiResponse::success(
            data: new AdminCompanyModerationResource($restored),
            message: 'ปลดระงับการใช้งานบริษัทเรียบร้อยแล้ว',
        );
    }
}
