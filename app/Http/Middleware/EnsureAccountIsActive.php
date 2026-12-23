<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Ends open sessions and tokens of an account that an administrator has switched off. */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->is_active) {
            return $next($request);
        }

        if ($request->is('api/*')) {
            return response()->json(['message' => 'This account is inactive.'], 403);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();

        return redirect()->route('login')->with('error', 'This account is inactive.');
    }
}
