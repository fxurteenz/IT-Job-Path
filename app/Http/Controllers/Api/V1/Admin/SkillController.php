<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Admin\Skills\AddSkillKeyword;
use App\Actions\Admin\Skills\DeleteAdminSkill;
use App\Actions\Admin\Skills\ListAdminSkills;
use App\Actions\Admin\Skills\MapAdminSkill;
use App\Actions\Admin\Skills\RejectUnmappedSkill;
use App\Actions\Admin\Skills\RemoveSkillKeyword;
use App\Actions\Admin\Skills\SaveAdminSkill;
use App\Actions\Admin\Skills\SkillSupport;
use App\Actions\Admin\Skills\SwapCanonicalSkill;
use App\Enums\ApprovalStatus;
use App\Enums\JobPostingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\ListAdminTermsRequest;
use App\Http\Requests\V1\Admin\MapTermRequest;
use App\Http\Requests\V1\Admin\SaveSkillRequest;
use App\Http\Requests\V1\Admin\StoreKeywordRequest;
use App\Http\Requests\V1\Admin\SwapCanonicalRequest;
use App\Http\Resources\V1\Admin\AdminSkillResource;
use App\Http\Resources\V1\Admin\AdminTermRejectResource;
use App\Http\Resources\V1\Admin\AdminUnmappedSkillResource;
use App\Models\Skill;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class SkillController extends Controller
{
    public function index(
        ListAdminTermsRequest $request,
        ListAdminSkills $listAdminSkills,
    ): JsonResponse {
        $result = $listAdminSkills->execute($request->validated());

        $resourceClass = $result['group'] === 'unmapped'
            ? AdminUnmappedSkillResource::class
            : AdminSkillResource::class;

        return ApiResponse::paginated(
            paginator: $result['skills'],
            resourceClass: $resourceClass,
            extraMeta: ['group_counts' => $result['group_counts']],
        );
    }

    public function show(int $skill): JsonResponse
    {
        $found = Skill::query()
            ->whereIn('status', [ApprovalStatus::Approved, ApprovalStatus::Pending])
            ->whereNull('canonical_id')
            ->findOrFail($skill);

        if ($found->status === ApprovalStatus::Pending) {
            $found->load(['requester:id,name,company_id', 'requester.company:id,name'])
                ->loadCount([
                    'jobPostings as postings_count' => fn (Builder $postings) => $postings
                        ->where('job_postings.status', '!=', JobPostingStatus::Draft),
                ]);

            return ApiResponse::success(new AdminUnmappedSkillResource($found));
        }

        return ApiResponse::success(
            new AdminSkillResource(SkillSupport::loadCanonical($found)),
        );
    }

    public function store(
        SaveSkillRequest $request,
        SaveAdminSkill $saveAdminSkill,
    ): JsonResponse {
        $created = $saveAdminSkill->execute($request->user(), $request->validated());

        return ApiResponse::created(
            data: new AdminSkillResource($created),
            message: 'สร้างรายการทักษะเรียบร้อยแล้ว',
        );
    }

    public function update(
        int $skill,
        SaveSkillRequest $request,
        SaveAdminSkill $saveAdminSkill,
    ): JsonResponse {
        $updated = $saveAdminSkill->execute($request->user(), $request->validated(), $skill);

        return ApiResponse::success(
            data: new AdminSkillResource($updated),
            message: 'แก้ไขรายการทักษะเรียบร้อยแล้ว',
        );
    }

    public function destroy(
        int $skill,
        DeleteAdminSkill $deleteAdminSkill,
    ): JsonResponse {
        $deleteAdminSkill->execute($skill);

        return ApiResponse::success(
            data: null,
            message: 'ลบรายการทักษะเรียบร้อยแล้ว',
        );
    }

    public function map(
        int $skill,
        MapTermRequest $request,
        MapAdminSkill $mapAdminSkill,
    ): JsonResponse {
        $result = $mapAdminSkill->execute($request->user(), $skill, $request->validated());

        return ApiResponse::success(
            data: new AdminSkillResource($result['skill']),
            message: $result['message'],
        );
    }

    public function storeKeyword(
        int $skill,
        StoreKeywordRequest $request,
        AddSkillKeyword $addSkillKeyword,
    ): JsonResponse {
        $result = $addSkillKeyword->execute(
            admin: $request->user(),
            skillId: $skill,
            rawName: (string) $request->validated('name'),
        );

        return ApiResponse::created(
            data: new AdminSkillResource($result['skill']),
            message: "เพิ่มคำพ้อง '{$result['keyword_name']}' เรียบร้อยแล้ว",
        );
    }

    public function destroyKeyword(
        int $skill,
        int $keyword,
        RemoveSkillKeyword $removeSkillKeyword,
    ): JsonResponse {
        $result = $removeSkillKeyword->execute($skill, $keyword);

        return ApiResponse::success(
            data: new AdminSkillResource($result['skill']),
            message: $result['message'],
        );
    }

    public function swapCanonical(
        int $skill,
        SwapCanonicalRequest $request,
        SwapCanonicalSkill $swapCanonicalSkill,
    ): JsonResponse {
        $result = $swapCanonicalSkill->execute(
            skillId: $skill,
            keywordId: (int) $request->validated('keyword_id'),
        );

        return ApiResponse::success(
            data: new AdminSkillResource($result['skill']),
            message: $result['message'],
        );
    }

    public function reject(
        int $skill,
        Request $request,
        RejectUnmappedSkill $rejectUnmappedSkill,
    ): JsonResponse {
        $result = $rejectUnmappedSkill->execute($request->user(), $skill);
        $count = $result['detached_postings_count'];

        return ApiResponse::success(
            data: new AdminTermRejectResource($result),
            message: "ปฏิเสธคำทักษะและถอดออกจากประกาศงาน {$count} รายการเรียบร้อยแล้ว",
        );
    }
}
