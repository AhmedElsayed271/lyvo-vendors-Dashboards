<?php

namespace App\Http\Middleware\dashboard;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureVendorIsActive
{
    /**
     * Block suspended vendors from using the dashboard after login.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::guard('user')->user();

        if ($user && $user->isSuspended()) {
            Auth::guard('user')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect(route('dashboard.adminlogin'))
                ->with('error', trans('admin.your account is suspended'));
        }

        return $next($request);
    }
}
