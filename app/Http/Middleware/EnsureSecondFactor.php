<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bez drugiego składnika (kod z aplikacji albo passkey) użytkownik widzi tylko
 * ustawienia bezpieczeństwa, gdzie musi go skonfigurować. Dotyczy wszystkich ról.
 */
class EnsureSecondFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! config('busapka.require_second_factor') || $user === null || $user->hasSecondFactor()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, __('Skonfiguruj logowanie dwuetapowe, aby kontynuować.'));
        }

        return redirect()->route('security.edit')
            ->with('status', 'second-factor-required');
    }
}
