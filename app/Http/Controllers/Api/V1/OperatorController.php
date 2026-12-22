<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Entitlement;
use App\Models\ExternalIdentity;
use App\Models\PracticeSession;
use App\Models\ProviderApiCall;
use App\Models\Tenant;
use App\Models\TenantInvoice;
use Illuminate\Http\JsonResponse;

class OperatorController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['data' => [
            'schools_enabled' => Tenant::query()->where('past_questions_enabled', true)->count(),
            'active_entitlements' => Entitlement::query()->where('status', 'active')->where('ends_at', '>', now())->count(),
            'active_learners_30d' => PracticeSession::query()->where('created_at', '>=', now()->subDays(30))->distinct('learner_identity_id')->count('learner_identity_id'),
            'completed_attempts_30d' => PracticeSession::query()->where('status', 'completed')->where('completed_at', '>=', now()->subDays(30))->count(),
            'provider_credits_30d' => ProviderApiCall::query()->where('occurred_at', '>=', now()->subDays(30))->sum('credits_used'),
            'outstanding_invoices_minor' => TenantInvoice::query()->whereIn('status', ['issued', 'overdue'])->sum('total_minor'),
            'public_learners' => ExternalIdentity::query()->whereNull('tenant_id')->where('role', 'student')->count(),
        ]]);
    }
}
