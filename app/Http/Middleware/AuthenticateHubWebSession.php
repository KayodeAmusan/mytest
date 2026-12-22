<?php

namespace App\Http\Middleware;

use App\Models\HubAccessToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateHubWebSession
{
    public const COOKIE = 'auracle_hub_session';

    public function handle(Request $request, Closure $next): Response
    {
        $plain = $request->cookie(self::COOKIE);
        $token = is_string($plain) && $plain !== ''
            ? HubAccessToken::query()->with(['identity.tenant'])
                ->where('token_hash', hash('sha256', $plain))
                ->where('expires_at', '>', now())->first()
            : null;

        if (! $token || ! $token->identity || $token->identity->status !== 'active') {
            return redirect()->route('home')->with('error', 'Your secure school session has expired. Open Past Questions again from your school portal.');
        }

        $token->forceFill(['last_used_at' => now()])->save();
        $request->attributes->set('hubIdentity', $token->identity);
        $request->attributes->set('hubToken', $token);

        return $next($request);
    }
}
