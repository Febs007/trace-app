<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            // Retrieve fresh user record from the Eloquent User model to avoid calling methods not defined on the Auth contract
            $user = null;
            if ($id = Auth::id()) {
                $user = \App\Models\User::find($id);
            }

            // If user record is missing or not active, logout and redirect to login
            if (! $user || (isset($user->status) && $user->status !== 'Active') || ! isset($user->status)) {
                Auth::logout();

                if ($request->hasSession()) {
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }

                return redirect()->route('login')->with('status', 'Akun Anda tidak aktif. Silakan hubungi administrator.');
            }
        }

        return $next($request);
    }
}
