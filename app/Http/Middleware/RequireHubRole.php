<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireHubRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $identity = $request->attributes->get('hubIdentity');
        if (! $identity || ! in_array($identity->role, $roles, true)) {
            return response()->json(['error' => ['code' => 'PERMISSION_DENIED', 'message' => 'This role cannot perform the requested action.']], 403);
        }

        return $next($request);
    }
}
