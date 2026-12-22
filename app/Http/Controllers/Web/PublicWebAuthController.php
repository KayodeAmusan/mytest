<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AuthenticateHubWebSession;
use App\Models\ExternalIdentity;
use App\Models\HubAccessToken;
use App\Models\PublicLearnerProfile;
use App\Models\User;
use App\Notifications\LearnerWelcomeNotification;
use App\Services\GuardianConsentService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicWebAuthController extends Controller
{
    public function showRegister(): View
    {
        abort_unless((bool) config('assessment.public_registration_enabled'), 404);

        return view('public.register');
    }

    public function register(Request $request, GuardianConsentService $consents): RedirectResponse
    {
        abort_unless((bool) config('assessment.public_registration_enabled'), 404);
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'], 'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'], 'date_of_birth' => ['required', 'date', 'before:today'],
            'guardian_name' => ['nullable', 'string', 'max:160'], 'guardian_email' => ['nullable', 'email:rfc', 'max:255', 'different:email'],
            'guardian_contact_acknowledged' => ['sometimes', 'accepted'], 'privacy_notice_acknowledged' => ['accepted'],
        ]);
        $minor = CarbonImmutable::parse($data['date_of_birth'])->age < 18;
        if ($minor) {
            $request->validate(['guardian_name' => ['required', 'string', 'max:160'], 'guardian_email' => ['required', 'email:rfc', 'different:email'], 'guardian_contact_acknowledged' => ['accepted']]);
        }
        [$identity, $profile] = DB::transaction(function () use ($data, $minor) {
            $user = User::query()->create(['name' => trim($data['first_name'].' '.$data['last_name']), 'email' => Str::lower($data['email']), 'password' => $data['password']]);
            $profile = PublicLearnerProfile::query()->create([
                'user_id' => $user->id, 'birth_date' => $data['date_of_birth'],
                'guardian_name' => $minor ? $data['guardian_name'] : null,
                'guardian_email' => $minor ? Str::lower($data['guardian_email']) : null,
                'consent_recorded_at' => null, 'consent_version' => '2026-12',
            ]);
            $identity = ExternalIdentity::query()->create([
                'user_id' => $user->id, 'public_id' => (string) Str::uuid(), 'opaque_id' => 'public:'.$user->id,
                'role' => 'student', 'status' => 'active',
                'attributes' => ['audience' => 'public', 'minor' => $minor], 'last_seen_at' => now(),
            ]);

            return [$identity, $profile];
        });
        if ($minor) {
            $consents->issue($profile);
        }
        Notification::route('mail', $identity->user->email)->notify(new LearnerWelcomeNotification);

        return redirect()->route('student.dashboard')->withCookie($this->cookie($identity));
    }

    public function showLogin(): View
    {
        return view('public.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email:rfc'], 'password' => ['required', 'string']]);
        $user = User::query()->where('email', Str::lower($data['email']))->first();
        $identity = $user ? ExternalIdentity::query()->where('user_id', $user->id)->whereNull('tenant_id')->where('role', 'student')->first() : null;
        if (! $user || ! $identity || $identity->status !== 'active' || ! Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['email' => 'The credentials are invalid or this account is unavailable.'])->onlyInput('email');
        }

        return redirect()->route('student.dashboard')->withCookie($this->cookie($identity));
    }

    private function cookie(ExternalIdentity $identity)
    {
        $plain = Str::random(80);
        $minutes = (int) config('assessment.access_token_ttl_minutes', 60);
        HubAccessToken::query()->create(['external_identity_id' => $identity->id, 'token_hash' => hash('sha256', $plain), 'expires_at' => now()->addMinutes($minutes)]);

        return cookie(AuthenticateHubWebSession::COOKIE, $plain, $minutes, '/', null, app()->environment('production'), true, false, 'lax');
    }
}
