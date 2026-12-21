<?php

namespace App\Http\Middleware\dashboard;

use Closure;
use Illuminate\Http\Request;

class permissionMiddleware
{
    /**
     * Allow access when the user has one of the supplied permissions.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @param  string  ...$permissions
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next, ...$permissions)
    {
        $user = auth('user')->user();

        if (!$user || empty($permissions)) {
            return abort(403);
        }

        $allowed = count($permissions) > 1
            ? $user->has_any_permissions($permissions)
            : $user->has_permission($permissions[0]);

        if ($allowed) {
            return $next($request);
        }

        return abort(403);
    }
}
