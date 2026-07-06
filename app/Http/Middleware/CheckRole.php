<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles)) {
            return response()->json([
                'statusCode' => 403,
                'message'   => 'Forbidden: insufficient permissions',
                'error'     => 'Forbidden',
                'path'      => '/' . $request->path(),
                'timestamp' => now()->toIso8601String(),
            ], 403);
        }

        return $next($request);
    }
}
