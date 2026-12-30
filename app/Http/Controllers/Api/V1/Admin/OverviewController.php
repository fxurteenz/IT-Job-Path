<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Admin\GetAdminOverview;
use App\Http\Resources\V1\Admin\AdminOverviewResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

final class OverviewController
{
    public function __invoke(GetAdminOverview $overview): JsonResponse
    {
        return ApiResponse::success(new AdminOverviewResource($overview->execute()));
    }
}
