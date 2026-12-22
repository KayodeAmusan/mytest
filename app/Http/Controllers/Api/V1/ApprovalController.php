<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApprovalDecisionRequest;
use App\Models\AccessRequest;
use App\Services\EntitlementApprovalService;
use Illuminate\Http\JsonResponse;

class ApprovalController extends Controller
{
    public function __invoke(ApprovalDecisionRequest $request, AccessRequest $accessRequest, EntitlementApprovalService $approvals): JsonResponse
    {
        $updated = $approvals->decide(
            $accessRequest,
            $request->attributes->get('hubIdentity'),
            $request->validated('action'),
            $request->validated('reason')
        );

        return response()->json(['data' => $updated]);
    }
}
