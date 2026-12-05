<?php

namespace App\Core\AuthRbac\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Ensure the authenticated user remains active; otherwise terminate the session.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->is_active) {
            Auth::guard('web')->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson() && ! $request->inertia()) {
                return response()->json([
                    'message' => 'Akun Anda berstatus nonaktif. Silakan hubungi Admin atau Tata Usaha.',
                ], Response::HTTP_FORBIDDEN);
            }

            return redirect()
                ->route('login')
                ->with('error', 'Akun Anda berstatus nonaktif. Silakan hubungi Admin atau Tata Usaha.');
        }

        return $next($request);
    }
}
