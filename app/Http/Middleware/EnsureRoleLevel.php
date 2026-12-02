<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRoleLevel
{
    /**
     * Allow access only to users whose role hierarchy_level <= $maxLevel (1 = Partner).
     */
    public function handle(Request $request, Closure $next, int $maxLevel): Response
    {
        $user = $request->user();

        if (!$user || !$user->canApproveLevel($maxLevel)) {
            abort(403, 'You do not have sufficient role authority for this action.');
        }

        return $next($request);
    }
}
