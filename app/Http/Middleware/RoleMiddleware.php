<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Log;


class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string  ...$roles  Allowed roles (e.g., 'librarian', 'admin')
     * @return \Symfony\Component\HttpFoundation\Response
     */

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // Check if user is authenticated
        if (!$user) {
            return response()->json([
                'success' => false,
                'code' => 401,
                'message' => 'Unauthenticated. Please login first.',
            ], 401);
        }

        // Check if user has required role
        if (!in_array($user->role, $roles)) {
            Log::warning('Unauthorized access attempt - Insufficient permissions', [
                'user_id' => $user->id,
                'email' => $user->email,
                'user_role' => $user->role,
                'route' => $request->path(),
                'method' => $request->method(),
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'success' => false,
                'code' => 403,
                'message' => 'Forbidden: You do not have permission to access this resource.',
            ], 403);
        }
        
        
            return $next($request);
    }
}
