<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\GuardianConsentService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuardianConsentController extends Controller
{
    public function show(string $token): View
    {
        return view('public.guardian-consent', [
            'token' => $token,
            'submitUrl' => route('guardian.consent.decide', ['token' => $token]),
        ]);
    }

    public function decide(Request $request, string $token, GuardianConsentService $consents): View
    {
        $data = $request->validate([
            'decision' => ['required', 'in:acknowledge,suspend,delete'],
            'understood' => ['accepted_if:decision,acknowledge'],
        ]);

        if ($data['decision'] === 'acknowledge') {
            $consents->verify($token);

            return view('public.guardian-consent-complete', ['decision' => 'acknowledged']);
        }

        if ($data['decision'] === 'delete') {
            $consents->requestDeletion($token);

            return view('public.guardian-consent-complete', ['decision' => 'deletion_requested']);
        }

        $consents->decline($token);

        return view('public.guardian-consent-complete', ['decision' => 'suspended']);
    }
}
