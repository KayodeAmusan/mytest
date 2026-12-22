<?php

namespace App\Services;

use App\Models\AccessRequest;
use App\Models\ApprovalAction;
use App\Models\AuditLog;
use App\Models\Entitlement;
use App\Models\ExternalIdentity;
use App\Models\PriceVersion;
use App\Models\Tenant;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EntitlementApprovalService
{
    public function decide(AccessRequest $request, ExternalIdentity $actor, string $action, ?string $reason = null): AccessRequest
    {
        if ($request->tenant_id !== $actor->tenant_id || ! in_array($actor->role, ['admin', 'school_admin', 'teacher'], true)) {
            throw new AuthorizationException('You cannot decide this request.');
        }
        if ($actor->role === 'teacher' && ! (bool) data_get($actor->attributes, 'teacher_approval_enabled', false)) {
            throw new AuthorizationException('Teacher approval is disabled by the school administrator.');
        }
        if ($actor->role === 'teacher' && ! $this->teacherCanApprove($actor, $request)) {
            throw new AuthorizationException('The learner is outside this teacher assignment.');
        }

        return DB::transaction(function () use ($request, $actor, $action, $reason) {
            $locked = AccessRequest::query()->lockForUpdate()->findOrFail($request->id);
            if ($locked->status !== 'pending') {
                return $locked;
            }

            if ($action === 'reject') {
                $locked->update(['status' => 'rejected', 'decided_at' => now()]);
                ApprovalAction::query()->create([
                    'access_request_id' => $locked->id,
                    'actor_identity_id' => $actor->id,
                    'action' => 'rejected',
                    'reason' => $reason,
                ]);
                $this->audit($locked, $actor, 'access_request.rejected');

                return $locked->refresh();
            }

            $tenant = Tenant::query()->lockForUpdate()->findOrFail($locked->tenant_id);
            $activeSeats = Entitlement::query()
                ->where('tenant_id', $tenant->id)
                ->where('status', 'active')
                ->where('ends_at', '>', now())
                ->count();
            if ($tenant->monthly_seat_cap !== null && $activeSeats >= $tenant->monthly_seat_cap) {
                throw ValidationException::withMessages(['approval' => 'The school monthly seat cap has been reached.']);
            }

            $price = PriceVersion::query()
                ->with('plan')
                ->where('audience', 'school')
                ->where('active', true)
                ->where('effective_from', '<=', now())
                ->where(fn ($query) => $query->whereNull('effective_to')->orWhere('effective_to', '>', now()))
                ->latest('effective_from')
                ->firstOrFail();

            $snapshot = [
                'tenant_code' => $tenant->code,
                'learner_public_id' => ExternalIdentity::query()->findOrFail($locked->learner_identity_id)->public_id,
                'exam_bodies' => $locked->exam_bodies,
                'subjects' => $locked->subjects,
                'price' => ['currency' => $price->currency, 'amount_minor' => $price->amount_minor, 'price_version_id' => $price->id],
                'approved_by_role' => $actor->role,
                'approved_at' => now()->toIso8601String(),
            ];

            $entitlement = Entitlement::query()->create([
                'public_id' => (string) Str::uuid(),
                'tenant_id' => $tenant->id,
                'learner_identity_id' => $locked->learner_identity_id,
                'access_request_id' => $locked->id,
                'price_version_id' => $price->id,
                'starts_at' => now(),
                'ends_at' => now()->addDays(30),
                'provider_credit_limit' => $price->plan->monthly_credit_limit,
                'approval_snapshot' => $snapshot,
            ]);

            $locked->update(['status' => 'approved', 'decided_at' => now()]);
            ApprovalAction::query()->create([
                'access_request_id' => $locked->id,
                'actor_identity_id' => $actor->id,
                'price_version_id' => $price->id,
                'action' => 'approved',
                'reason' => $reason,
                'snapshot' => $snapshot,
            ]);
            $this->audit($entitlement, $actor, 'entitlement.activated');

            return $locked->refresh();
        });
    }

    private function teacherCanApprove(ExternalIdentity $teacher, AccessRequest $request): bool
    {
        $learner = ExternalIdentity::query()->find($request->learner_identity_id);
        $learnerClass = data_get($learner?->attributes, 'class');
        $learnerSection = data_get($learner?->attributes, 'section');
        $approvalAssignments = (array) data_get($teacher->attributes, 'approval_assignments', []);

        return $learnerClass !== null && collect($approvalAssignments)->contains(function ($assignment) use ($learnerClass, $learnerSection) {
            if (! is_array($assignment) || (string) ($assignment['class_ref'] ?? '') !== (string) $learnerClass) {
                return false;
            }

            $assignedSection = $assignment['section_ref'] ?? null;

            return $assignedSection === null || ($learnerSection !== null && (string) $assignedSection === (string) $learnerSection);
        });
    }

    private function audit(object $entity, ExternalIdentity $actor, string $action): void
    {
        AuditLog::query()->create([
            'tenant_id' => $actor->tenant_id,
            'actor_identity_id' => $actor->id,
            'action' => $action,
            'entity_type' => class_basename($entity),
            'entity_id' => (string) ($entity->public_id ?? $entity->id),
            'after' => method_exists($entity, 'toArray') ? $entity->toArray() : null,
            'request_id' => request()->header('X-Request-ID'),
            'ip_hash' => request()->ip() ? hash('sha256', request()->ip().'|'.config('app.key')) : null,
        ]);
    }
}
