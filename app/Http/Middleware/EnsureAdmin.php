<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        if (($user->role ?? 'user') !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Admin only.',
            ], 403);
        }

        return $next($request);
    }
}