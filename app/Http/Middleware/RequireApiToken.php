<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('support.api_token');
        if ($expected === '') {
            return response()->json(['error' => 'API disabled: SUPPORT_API_TOKEN is not set.'], 503);
        }
        $given = (string) $request->bearerToken();
        if ($given === '' || ! hash_equals($expected, $given)) {
            return response()->json(['error' => 'Missing or invalid bearer token.'], 401);
        }

        return $next($request);
    }
}
