<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Actions\Public\ListApprovedSkills;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Public\MasterDataRequest;
use App\Http\Resources\V1\SkillOptionResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

final class SkillController extends Controller
{
    public function index(MasterDataRequest $request, ListApprovedSkills $action): JsonResponse
    {
        $items = $action->execute($request->validated());

        return ApiResponse::collection(SkillOptionResource::collection($items));
    }
}
