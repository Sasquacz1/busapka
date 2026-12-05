<?php

namespace App\Http\Middleware;

use App\Support\Audit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Zablokowanie konta działa natychmiast: przy następnym żądaniu sesja jest kończona.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->is_active) {
            Audit::record('auth.session_terminated', $user, ['reason' => 'account_deactivated'], $user);

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => __('Konto zostało zablokowane. Skontaktuj się z administratorem.')]);
        }

        return $next($request);
    }
}
