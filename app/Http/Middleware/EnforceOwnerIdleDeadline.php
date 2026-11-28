<?php

namespace App\Http\Middleware;

use App\Support\OwnerSessionTiming;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class EnforceOwnerIdleDeadline
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $session = $request->session();

        // SitePulse disables remember-me. Enforce this for actual web logins,
        // including sessions left open when deploying this feature.
        if ($session->has($guard->getName())
            || ($request->cookies->has($guard->getRecallerName()) && $guard->user() !== null)
        ) {
            if (OwnerSessionTiming::snapshot($session) === null) {
                $guard->logoutCurrentDevice();
                $session->invalidate();
                $session->regenerateToken();

                if (! $request->routeIs('logout', 'dashboard', 'monitors.*', 'owner-session.*', '*livewire.update')) {
                    return $next($request);
                }

                return $request->expectsJson() || $request->routeIs('owner-session.*', '*livewire.update')
                    ? response()->json(['message' => 'Sign in again to continue.'], 401)
                    : redirect()->route('login');
            }
        }

        $response = $next($request);

        if ($response->getStatusCode() < 400
            && $request->routeIs('dashboard', 'monitors.*')
            && ($request->isMethod('GET') || ! $request->isMethodSafe())
            && ! $request->ajax()
            && ! $request->prefetch()
            && ! $request->isPrecognitive()
            && $request->header('Sec-Fetch-Mode') === 'navigate'
            && $request->header('Sec-Fetch-User') === '?1'
            && in_array($request->header('Sec-Fetch-Site'), ['same-origin', 'none'], true)
            && $guard->user()?->isOwner()
            && OwnerSessionTiming::snapshot($session) !== null
        ) {
            OwnerSessionTiming::renew($session);
        }

        return $response;
    }
}
