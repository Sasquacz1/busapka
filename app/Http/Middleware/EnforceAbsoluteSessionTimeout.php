<?php

namespace App\Http\Middleware;

use App\Support\Audit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Twardy limit długości sesji liczony od zalogowania (niezależny od aktywności).
 * Znacznik czasu ustawia listener logowania (App\Listeners\RecordAuthenticationEvents).
 */
class EnforceAbsoluteSessionTimeout
{
    public const SESSION_KEY = 'auth.authenticated_at';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        $session = $request->session();
        $startedAt = (int) $session->get(self::SESSION_KEY, 0);

        if ($startedAt === 0) {
            $session->put(self::SESSION_KEY, now()->getTimestamp());

            return $next($request);
        }

        $limitSeconds = (int) config('busapka.session_absolute_minutes') * 60;

        if (now()->getTimestamp() - $startedAt > $limitSeconds) {
            Audit::record('auth.session_expired', $user, ['reason' => 'absolute_timeout'], $user);

            Auth::guard('web')->logout();
            $session->invalidate();
            $session->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => __('Sesja wygasła. Zaloguj się ponownie.')]);
        }

        return $next($request);
    }
}
