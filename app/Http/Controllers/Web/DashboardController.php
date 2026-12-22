<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AccessRequest;
use App\Models\Entitlement;
use App\Models\ExternalIdentity;
use App\Models\GuardianLink;
use App\Models\InvoiceLine;
use App\Models\PracticeSession;
use App\Models\PriceVersion;
use App\Models\ProviderApiCall;
use App\Models\Tenant;
use App\Models\TenantInvoice;
use App\Models\TopicMasterySnapshot;
use App\Services\LearningRecommendationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function redirect(Request $request)
    {
        return redirect()->route(match (strtolower($this->identity($request)->role)) {
            'student' => 'student.dashboard',
            'parent' => 'parent.dashboard',
            'teacher' => 'teacher.analytics',
            'admin', 'school_admin' => 'school.access-requests',
            'auracle_admin' => 'operator.dashboard',
            default => 'home',
        });
    }

    public function student(Request $request, LearningRecommendationService $recommendations)
    {
        $identity = $this->identity($request);
        $entitlement = Entitlement::query()->where('learner_identity_id', $identity->id)
            ->where('status', 'active')->where('ends_at', '>', now())->latest('ends_at')->first();
        $completed = PracticeSession::query()->where('learner_identity_id', $identity->id)
            ->where('status', 'completed')->whereNotNull('completed_at')->get();
        $sessions = PracticeSession::query()->where('learner_identity_id', $identity->id)->latest()->limit(8)->get();
        $publicPrice = $identity->tenant_id === null ? PriceVersion::query()->where('audience', 'public')->where('active', true)
            ->where('effective_from', '<=', now())->latest('effective_from')->first() : null;

        return view('student.dashboard', $this->base($identity, 'dashboard') + [
            'entitlement' => $entitlement ? [
                'exam_body' => data_get($entitlement->approval_snapshot, 'exam_bodies.0', 'exam'),
                'credits_remaining' => max(0, $entitlement->provider_credit_limit - $entitlement->provider_credits_used),
                'ends_at' => $entitlement->ends_at?->format('d M Y'),
            ] : null,
            'summary' => ['completed' => $completed->count(),
                'average_score' => round((float) $completed->avg('score_percent')),
                'practice_time' => $this->duration($completed->sum(fn ($item) => $item->started_at && $item->completed_at ? $item->started_at->diffInSeconds($item->completed_at) : 0)),
                'streak' => $this->streak($completed), 'score_trend' => $recommendations->trend($identity)['label']],
            'attempts' => $sessions->map(fn ($session) => [
                'subject' => ucfirst($session->subject), 'exam_body' => $session->exam_type,
                'completed_at' => $session->completed_at?->diffForHumans(), 'score' => round((float) $session->score_percent),
                'status' => $session->status, 'url' => $session->status === 'completed' ? route('student.results.show', $session) : null,
            ])->all(),
            'weakTopics' => $recommendations->priorities($identity),
            'isPublicLearner' => $identity->tenant_id === null,
            'publicPrice' => $publicPrice ? $this->money((int) $publicPrice->amount_minor) : null,
        ]);
    }

    public function accessRequest(Request $request)
    {
        $identity = $this->identity($request);
        $price = PriceVersion::query()->where('audience', 'school')->where('active', true)
            ->where('effective_from', '<=', now())->latest('effective_from')->first();

        return view('student.access-request', $this->base($identity, 'request') + [
            'formattedPrice' => $price ? $this->money($price->amount_minor) : 'Price confirmed on approval',
        ]);
    }

    public function practice(Request $request)
    {
        $identity = $this->identity($request);

        $entitlement = Entitlement::query()->where('learner_identity_id', $identity->id)
            ->where('status', 'active')->where('starts_at', '<=', now())->where('ends_at', '>', now())->latest('ends_at')->first();

        return view('student.practice-setup', $this->base($identity, 'practice') + [
            'examBodies' => (array) data_get($entitlement?->approval_snapshot, 'exam_bodies', []),
            'hasEntitlement' => (bool) $entitlement,
        ]);
    }

    public function result(Request $request, PracticeSession $practiceSession, LearningRecommendationService $recommendations)
    {
        $identity = $this->identity($request);
        abort_unless($practiceSession->learner_identity_id === $identity->id, 404);

        $correct = (int) ($practiceSession->correct_count ?? 0);
        $questionCount = max(1, (int) $practiceSession->question_count);

        $topicSummary = collect($practiceSession->topic_summary ?? [])->map(fn ($values, $name) => [
            'name' => ucfirst((string) $name), 'accuracy' => round((float) ($values['accuracy_percent'] ?? 0)),
            'correct' => (int) ($values['correct'] ?? 0), 'total' => (int) ($values['attempted'] ?? 0),
        ])->values()->all();
        $priority = collect($recommendations->priorities($identity, 10))->firstWhere('subject', ucfirst($practiceSession->subject));
        $trend = $recommendations->trend($identity, $practiceSession);

        return view('student.results', $this->base($identity, 'history') + [
            'result' => [
                'subject' => ucfirst($practiceSession->subject),
                'exam_body' => $practiceSession->exam_type,
                'completed_at' => $practiceSession->completed_at?->format('d M Y, H:i'),
                'score' => round((float) ($practiceSession->score_percent ?? 0)),
                'correct' => $correct,
                'total' => $questionCount,
                'duration' => $practiceSession->started_at && $practiceSession->completed_at
                    ? $practiceSession->started_at->diffForHumans($practiceSession->completed_at, true)
                    : '—',
                'improvement' => $trend['label'],
                'recommendation' => $priority['advice'] ?? 'Complete another diagnostic to build a more reliable topic recommendation.',
            ],
            'topics' => $topicSummary,
            'review' => [],
        ]);
    }

    public function history(Request $request)
    {
        $identity = $this->identity($request);
        $query = PracticeSession::query()->where('learner_identity_id', $identity->id)->where('status', 'completed');
        if ($request->filled('exam_type')) {
            $query->where('exam_type', $request->string('exam_type'));
        }
        if ($request->filled('subject')) {
            $query->where('subject', $request->string('subject')->lower());
        }

        return view('student.history', $this->base($identity, 'history') + [
            'sessions' => $query->latest('completed_at')->paginate(12)->withQueryString(),
        ]);
    }

    public function parent(Request $request)
    {
        $identity = $this->identity($request);
        $links = GuardianLink::query()->where('guardian_identity_id', $identity->id)->get();
        $children = $links->values()->map(function ($link, $index) {
            $learner = ExternalIdentity::with('tenant')->find($link->learner_identity_id);
            $sessions = $learner ? PracticeSession::query()->where('learner_identity_id', $learner->id)->get() : collect();
            $entitlement = $learner ? Entitlement::query()->where('learner_identity_id', $learner->id)
                ->where('status', 'active')->where('ends_at', '>', now())->first() : null;

            return ['name' => 'Linked learner '.($index + 1), 'school' => $learner?->tenant?->name,
                'class' => data_get($learner?->attributes, 'class'), 'entitlement_status' => $entitlement ? 'active' : 'pending',
                'sessions' => $sessions->where('status', 'completed')->count(),
                'average_score' => round((float) $sessions->avg('score_percent')), 'practice_time' => '—',
                'last_active' => optional($sessions->sortByDesc('completed_at')->first()?->completed_at)->diffForHumans() ?? 'No activity',
                'subjects' => [], 'weak_topics' => []];
        })->all();

        return view('parent.dashboard', $this->base($identity, 'dashboard') + compact('children'));
    }

    public function teacher(Request $request)
    {
        $identity = $this->identity($request);
        $learnerIds = ExternalIdentity::query()->where('tenant_id', $identity->tenant_id)->where('role', 'student')->pluck('id');
        $snapshots = TopicMasterySnapshot::query()->whereIn('learner_identity_id', $learnerIds)
            ->select('topic', DB::raw('SUM(attempted) attempted'), DB::raw('SUM(correct) correct'))
            ->groupBy('topic')->orderBy('topic')->get();
        $topics = $snapshots->map(function ($row) {
            $accuracy = $row->attempted ? round(($row->correct / $row->attempted) * 100) : 0;

            return ['name' => ucfirst($row->topic), 'questions' => $row->attempted, 'accuracy' => $accuracy, 'trend' => '—'];
        })->all();

        return view('teacher.analytics', $this->base($identity, 'analytics') + [
            'className' => data_get($identity->attributes, 'class', 'Assigned learners'),
            'classes' => collect(data_get($identity->attributes, 'assigned_classes', []))->map(fn ($class) => ['id' => $class, 'name' => $class])->all(),
            'subjects' => [], 'topics' => $topics, 'students' => [],
            'summary' => ['active_learners' => $learnerIds->count(), 'participation' => 0, 'average_score' => 0, 'needs_attention' => 0],
        ]);
    }

    public function schoolRequests(Request $request)
    {
        $identity = $this->identity($request);
        $requests = AccessRequest::query()->where('tenant_id', $identity->tenant_id)->where('status', 'pending')->latest()->get()
            ->map(function ($item) {
                $learner = ExternalIdentity::find($item->learner_identity_id);

                return ['id' => $item->public_id, 'learner' => 'Learner '.$item->learner_identity_id,
                    'class' => data_get($learner?->attributes, 'class', '—'), 'exam_bodies' => $item->exam_bodies,
                    'requested_at' => $item->requested_at?->diffForHumans(), 'formatted_price' => 'Confirmed on approval',
                    'approve_url' => route('school.access-requests.decide', [$item, 'approve']),
                    'reject_url' => route('school.access-requests.decide', [$item, 'reject'])];
            })->all();
        $tenant = Tenant::find($identity->tenant_id);
        $seatUsage = Entitlement::query()->where('tenant_id', $identity->tenant_id)->where('status', 'active')->where('ends_at', '>', now())->count();

        return view('school.access-requests', $this->base($identity, 'approvals') + [
            'requests' => $requests, 'seatUsage' => $seatUsage, 'seatCap' => $tenant?->monthly_seat_cap,
        ]);
    }

    public function schoolBilling(Request $request)
    {
        $identity = $this->identity($request);
        $invoice = TenantInvoice::query()->where('tenant_id', $identity->tenant_id)->latest()->first();
        $lines = $invoice ? InvoiceLine::query()->where('tenant_invoice_id', $invoice->id)->get() : collect();
        $tenant = Tenant::find($identity->tenant_id);

        return view('school.billing', $this->base($identity, 'billing') + [
            'summary' => ['billable_learners' => $lines->count(),
                'pending_requests' => AccessRequest::where('tenant_id', $identity->tenant_id)->where('status', 'pending')->count(),
                'invoice_total' => $this->money((int) ($invoice?->total_minor ?? 0)),
                'billing_period' => $invoice?->created_at?->format('F Y') ?? now()->format('F Y'),
                'seat_cap' => $tenant?->monthly_seat_cap ?? 'Not set'],
            'invoice' => ['status' => $invoice?->status ?? 'pending', 'total' => $this->money((int) ($invoice?->total_minor ?? 0)),
                'lines' => $lines->map(fn ($line) => ['learner' => 'Learner '.$line->learner_identity_id, 'class' => '—',
                    'exam_bodies' => data_get($line->price_snapshot, 'exam_bodies', []), 'approver' => 'Audited approval',
                    'active_from' => $line->created_at?->format('d M Y'), 'amount' => $this->money((int) $line->total_minor)])->all()],
        ]);
    }

    public function operator(Request $request)
    {
        $identity = $this->identity($request);
        $latestProvider = ProviderApiCall::query()->latest('occurred_at')->first();

        return view('operator.dashboard', $this->base($identity, 'dashboard') + [
            'summary' => ['active_learners' => Entitlement::where('status', 'active')->where('ends_at', '>', now())->count(),
                'monthly_billed' => $this->money((int) TenantInvoice::query()->whereMonth('created_at', now()->month)->sum('total_minor')),
                'credits_used' => ProviderApiCall::query()->whereMonth('occurred_at', now()->month)->sum('credits_used'),
                'credits_remaining' => $latestProvider?->credits_remaining ?? 0, 'gross_margin' => 0],
            'provider' => ['status' => $latestProvider && ($latestProvider->status_code ?? 500) < 500 ? 'active' : 'pending',
                'p95_latency' => $latestProvider?->latency_ms ? $latestProvider->latency_ms.'ms' : '—',
                'rate_limited_pct' => '—', 'queue_age' => '—'],
            'tenants' => Tenant::query()->orderBy('name')->get()->map(fn ($tenant) => ['name' => $tenant->name,
                'active_learners' => Entitlement::where('tenant_id', $tenant->id)->where('status', 'active')->count(),
                'attempts' => 0, 'credits_used' => ProviderApiCall::where('tenant_id', $tenant->id)->sum('credits_used'), 'invoice_status' => 'pending'])->all(),
        ]);
    }

    public function pricing(Request $request)
    {
        $identity = $this->identity($request);

        return view('operator.pricing', $this->base($identity, 'pricing') + [
            'prices' => PriceVersion::query()->with('plan')->latest('effective_from')->get()->map(fn ($price) => [
                'audience' => $price->audience, 'formatted_amount' => $this->money((int) $price->amount_minor),
                'credit_allowance' => $price->plan?->monthly_credit_limit ?? 0,
                'effective_from' => $price->effective_from?->format('d M Y'), 'status' => $price->active ? 'active' : 'inactive'])->all(),
        ]);
    }

    /** @return array<string,mixed> */
    private function base(ExternalIdentity $identity, string $active): array
    {
        $items = match (strtolower($identity->role)) {
            'student' => [['label' => 'Dashboard', 'url' => route('student.dashboard'), 'key' => 'dashboard'], ['label' => 'Practice', 'url' => route('student.practice.new'), 'key' => 'practice'], ['label' => 'History', 'url' => route('student.history'), 'key' => 'history'], ['label' => 'Request access', 'url' => route('student.access.request'), 'key' => 'request']],
            'parent' => [['label' => 'Children', 'url' => route('parent.dashboard'), 'key' => 'dashboard']],
            'teacher' => [['label' => 'Analytics', 'url' => route('teacher.analytics'), 'key' => 'analytics'], ['label' => 'Approvals', 'url' => route('school.access-requests'), 'key' => 'approvals']],
            'admin', 'school_admin' => [['label' => 'Approvals', 'url' => route('school.access-requests'), 'key' => 'approvals'], ['label' => 'Billing', 'url' => route('school.billing'), 'key' => 'billing']],
            'auracle_admin' => [['label' => 'Network', 'url' => route('operator.dashboard'), 'key' => 'dashboard'], ['label' => 'Pricing', 'url' => route('operator.pricing'), 'key' => 'pricing'], ['label' => 'Integrations', 'url' => route('operator.integrations.edit'), 'key' => 'integrations']],
            default => [],
        };

        return ['viewer' => ['name' => 'Secure school user', 'role' => str_replace('_', ' ', ucfirst($identity->role))],
            'brand' => (array) data_get($identity->attributes, 'brand', []),
            'navigation' => collect($items)->map(fn ($item) => $item + ['active' => $item['key'] === $active])->all()];
    }

    private function identity(Request $request): ExternalIdentity
    {
        return $request->attributes->get('hubIdentity');
    }

    private function money(int $minor): string
    {
        return '₦'.number_format($minor / 100, 2);
    }

    private function duration(int $seconds): string
    {
        return $seconds >= 3600 ? floor($seconds / 3600).'h '.floor(($seconds % 3600) / 60).'m' : floor($seconds / 60).'m';
    }

    private function streak($sessions): int
    {
        $days = $sessions->pluck('completed_at')->filter()->map->toDateString()->unique()->sortDesc()->values();
        $cursor = now()->startOfDay();
        if ($days->first() !== $cursor->toDateString()) {
            $cursor->subDay();
        }
        $streak = 0;
        foreach ($days as $day) {
            if ($day !== $cursor->toDateString()) {
                break;
            }
            $streak++;
            $cursor->subDay();
        }

        return $streak;
    }
}
