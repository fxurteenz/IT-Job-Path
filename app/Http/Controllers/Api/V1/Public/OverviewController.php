<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Actions\Public\GetPublicOverview;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\PublicOverviewResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

final class OverviewController extends Controller
{
    public function __invoke(GetPublicOverview $getPublicOverview): JsonResponse
    {
        return ApiResponse::success(
            new PublicOverviewResource($getPublicOverview->execute()),
        );
    }
}
