<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireHubWebRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $identity = $request->attributes->get('hubIdentity');
        abort_unless($identity && in_array(strtolower($identity->role), array_map('strtolower', $roles), true), 403);

        return $next($request);
    }
}
