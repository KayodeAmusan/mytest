<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AuthenticateHubWebSession;
use App\Models\ExternalIdentity;
use App\Models\HubAccessToken;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OperatorAuthController extends Controller
{
    public function show(): View
    {
        return view('operator.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email:rfc'], 'password' => ['required', 'string']]);
        $user = User::query()->where('email', Str::lower($data['email']))->first();
        $identity = $user ? ExternalIdentity::query()
            ->where('user_id', $user->id)->whereNull('tenant_id')->where('role', 'auracle_admin')->where('status', 'active')->first() : null;

        if (! $user || ! $identity || ! Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['email' => 'The supplied operator credentials are invalid.'])->onlyInput('email');
        }

        $plain = Str::random(80);
        HubAccessToken::query()->create([
            'external_identity_id' => $identity->id,
            'token_hash' => hash('sha256', $plain),
            'expires_at' => now()->addMinutes((int) config('assessment.access_token_ttl_minutes', 60)),
        ]);

        $cookie = cookie(AuthenticateHubWebSession::COOKIE, $plain,
            (int) config('assessment.access_token_ttl_minutes', 60), '/', null,
            app()->environment('production'), true, false, 'strict');

        return redirect()->route('operator.dashboard')->withCookie($cookie);
    }

    public function logout(Request $request): RedirectResponse
    {
        $plain = $request->cookie(AuthenticateHubWebSession::COOKIE);
        if (is_string($plain) && $plain !== '') {
            HubAccessToken::query()->where('token_hash', hash('sha256', $plain))->delete();
        }

        return redirect()->route('operator.login')->withoutCookie(AuthenticateHubWebSession::COOKIE);
    }
}
