<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMcpToken
{
    /**
     * Allow the request only when it carries the bearer token set in MCP_TOKEN.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = config('services.mcp.token');

        if (blank($token) || ! hash_equals($token, (string) $request->bearerToken())) {
            abort(401);
        }

        return $next($request);
    }
}
