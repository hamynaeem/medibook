<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Forbidden. You do not have permission to access this resource.',
                ], 403);
            }
            abort(403, 'Unauthorized');
        }

        if ($user->status === 'suspended') {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => 'Your account has been suspended.'], 403);
            }
            auth()->logout();
            return redirect()->route('admin.login')->withErrors(['email' => 'Your account is suspended.']);
        }

        return $next($request);
    }
}
