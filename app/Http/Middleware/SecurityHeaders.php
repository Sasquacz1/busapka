<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Nagłówki bezpieczeństwa dla każdej odpowiedzi aplikacji.
 * nginx ustawia część z nich także dla plików statycznych (docker/nginx/security-headers.conf).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // Nonce musi istnieć, zanim widok wyrenderuje znaczniki <script>.
        Vite::useCspNonce();

        $response = $next($request);
        $headers = $response->headers;

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'same-origin');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $headers->set('Cross-Origin-Resource-Policy', 'same-origin');
        $headers->set('Permissions-Policy', implode(', ', [
            'accelerometer=()', 'camera=()', 'geolocation=()', 'gyroscope=()', 'magnetometer=()',
            'microphone=()', 'payment=()', 'usb=()', 'browsing-topics=()',
            'publickey-credentials-create=(self)', 'publickey-credentials-get=(self)',
        ]));
        $headers->remove('X-Powered-By');

        if (config('busapka.hsts.enabled') && $request->isSecure()) {
            $hsts = 'max-age='.(int) config('busapka.hsts.max_age');
            if (config('busapka.hsts.include_subdomains')) {
                $hsts .= '; includeSubDomains';
            }
            $headers->set('Strict-Transport-Security', $hsts);
        }

        // Strony aplikacji nie mogą trafić do żadnego cache (przeglądarka, Cloudflare, proxy).
        if (! $response instanceof BinaryFileResponse) {
            $headers->set('Cache-Control', 'no-store, private');
            $headers->set('Pragma', 'no-cache');
        }

        if (config('busapka.csp.enabled')) {
            $name = config('busapka.csp.report_only')
                ? 'Content-Security-Policy-Report-Only'
                : 'Content-Security-Policy';
            $headers->set($name, $this->contentSecurityPolicy($request, (string) Vite::cspNonce()));
        }

        return $response;
    }

    private function contentSecurityPolicy(Request $request, string $nonce): string
    {
        $script = ["'self'", "'nonce-{$nonce}'", "'strict-dynamic'"];
        if (config('busapka.csp.allow_unsafe_eval')) {
            $script[] = "'unsafe-eval'";
        }

        $connect = ["'self'"];
        $style = ["'self'", "'unsafe-inline'"];

        // Serwer deweloperski Vite (tylko lokalnie).
        if (app()->environment('local')) {
            $dev = ['http://localhost:5173', 'http://127.0.0.1:5173', 'http://[::1]:5173'];
            $script = [...$script, ...$dev];
            $style = [...$style, ...$dev];
            $connect = [...$connect, ...$dev, 'ws://localhost:5173', 'ws://127.0.0.1:5173', 'ws://[::1]:5173'];
        }

        $directives = [
            'default-src' => ["'self'"],
            'script-src' => $script,
            'style-src' => $style,
            'img-src' => ["'self'", 'data:', 'blob:'],
            'font-src' => ["'self'", 'data:'],
            'connect-src' => $connect,
            'media-src' => ["'self'"],
            'worker-src' => ["'self'"],
            'manifest-src' => ["'self'"],
            'object-src' => ["'none'"],
            'base-uri' => ["'none'"],
            'form-action' => ["'self'"],
            'frame-ancestors' => ["'none'"],
            'frame-src' => ["'none'"],
        ];

        $policy = collect($directives)
            ->map(fn (array $values, string $name) => $name.' '.implode(' ', array_unique($values)))
            ->values()
            ->all();

        if ($request->isSecure()) {
            $policy[] = 'upgrade-insecure-requests';
        }

        $policy[] = 'report-uri '.config('busapka.csp.report_uri');

        return implode('; ', $policy);
    }
}
