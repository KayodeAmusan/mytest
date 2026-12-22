<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\PublicSubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PublicCheckoutController extends Controller
{
    public function __invoke(Request $request, PublicSubscriptionService $subscriptions): RedirectResponse
    {
        $identity = $request->attributes->get('hubIdentity');
        abort_unless($identity && $identity->tenant_id === null && $identity->role === 'student', 403);
        $intent = $subscriptions->initialize($identity, (string) Str::uuid());

        return redirect()->away($intent->authorization_url);
    }
}
