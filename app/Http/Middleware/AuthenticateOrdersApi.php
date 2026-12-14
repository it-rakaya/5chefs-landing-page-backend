<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateOrdersApi
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = config('services.orders.token');
        abort_unless(is_string($token) && $token !== '' && hash_equals($token, $request->bearerToken() ?? ''), 401);

        return $next($request);
    }
}
