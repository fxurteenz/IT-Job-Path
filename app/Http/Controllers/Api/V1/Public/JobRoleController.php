<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Actions\Public\ListJobRoles;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Public\MasterDataRequest;
use App\Http\Resources\V1\JobRoleSummaryResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

final class JobRoleController extends Controller
{
    public function index(MasterDataRequest $request, ListJobRoles $action): JsonResponse
    {
        $items = $action->execute($request->validated());

        return ApiResponse::collection(JobRoleSummaryResource::collection($items));
    }
}
