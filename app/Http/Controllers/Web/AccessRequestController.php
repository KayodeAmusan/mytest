<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AccessRequest;
use App\Services\EntitlementApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AccessRequestController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $identity = $request->attributes->get('hubIdentity');
        $data = $request->validate([
            'exam_bodies' => ['required', 'array', 'min:1', 'max:3'],
            'exam_bodies.*' => ['required', 'string', Rule::in(['jamb', 'waec', 'neco'])],
            'subjects' => ['nullable', 'array', 'max:12'],
            'subjects.*' => ['string', 'max:96', 'distinct'],
            'request_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $pending = AccessRequest::query()
            ->where('learner_identity_id', $identity->id)
            ->where('status', 'pending')
            ->first();

        if (! $pending) {
            AccessRequest::query()->create([
                'public_id' => (string) Str::uuid(),
                'tenant_id' => $identity->tenant_id,
                'learner_identity_id' => $identity->id,
                'exam_bodies' => array_values(array_unique($data['exam_bodies'])),
                'subjects' => $data['subjects'] ?? null,
                'request_note' => $data['request_note'] ?? null,
                'requested_at' => now(),
            ]);
        }

        return redirect()->route('student.dashboard')->with(
            'success',
            $pending ? 'Your request is already awaiting review.' : 'Your access request was sent for review.'
        );
    }

    public function decide(
        Request $request,
        AccessRequest $accessRequest,
        EntitlementApprovalService $approvals,
        string $action
    ): RedirectResponse {
        abort_unless(in_array($action, ['approve', 'reject'], true), 404);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:1000']]);
        $updated = $approvals->decide(
            $accessRequest,
            $request->attributes->get('hubIdentity'),
            $action,
            $data['reason'] ?? null
        );

        return redirect()->route('school.access-requests')->with(
            'success',
            $updated->status === 'approved' ? 'Learner access approved.' : 'Access request rejected.'
        );
    }
}
