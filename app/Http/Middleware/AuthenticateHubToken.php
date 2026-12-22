<?php

namespace App\Http\Middleware;

use App\Models\HubAccessToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateHubToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $plain = $request->bearerToken();
        $token = $plain ? HubAccessToken::query()
            ->with('identity')
            ->where('token_hash', hash('sha256', $plain))
            ->where('expires_at', '>', now())
            ->first() : null;

        if (! $token || ! $token->identity || $token->identity->status !== 'active') {
            return response()->json(['error' => ['code' => 'AUTHENTICATION_REQUIRED', 'message' => 'A valid hub token is required.']], 401);
        }

        $token->forceFill(['last_used_at' => now()])->save();
        $request->attributes->set('hubIdentity', $token->identity);
        $request->attributes->set('hubToken', $token);

        return $next($request);
    }
}
