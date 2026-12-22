<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protects every website login (Admin, Donor and Organization):
 * - logs the user out after a period of no activity
 * - stops the browser keeping copies of pages, so the Back button
 *   cannot show private pages after logout
 */
class SecureSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');

        if ($user) {
            $minutes = config("amanahfund.idle_logout_minutes.{$user->role}")
                ?? config('amanahfund.idle_logout_minutes.default');

            $lastActive = $request->session()->get('last_active_at');
            $isIdle = $lastActive && now()->timestamp - $lastActive >= $minutes * 60;

            // "Remember me" is no longer offered, so old remember cookies end here.
            if (($isIdle || Auth::guard('web')->viaRemember()) && ! $request->routeIs('logout')) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return $this->withoutCache(
                    redirect()->guest(route('login'))->with('status', $isIdle
                        ? "You were logged out after {$minutes} minutes of no activity. Please log in again."
                        : 'Please log in again.')
                );
            }

            $request->session()->put('last_active_at', now()->timestamp);
        }

        return $this->withoutCache($next($request));
    }

    private function withoutCache(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');

        return $response;
    }
}