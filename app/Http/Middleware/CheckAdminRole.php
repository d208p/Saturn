<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckAdminRole
{
    /**
     * Handle an incoming request.
     * Usage in routes: ->middleware('admin.role:manager') or ['manager', 'accountant']
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        // 1. Must be authenticated and have is_admin = true
        if (!$user || !$user->isAdmin()) {
            abort(403, 'Unauthorized access.');
        }

        // 2. If specific roles are required, check if user matches one of them
        if (!empty($roles) && !in_array($user->role, $roles)) {
            abort(403, 'You do not have the required role to access this section.');
        }

        return $next($request);
    }
}