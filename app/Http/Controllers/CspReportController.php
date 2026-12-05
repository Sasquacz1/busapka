<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Odbiera raporty naruszeń CSP z przeglądarek. Endpoint publiczny, więc:
 * limit żądań (routes/web.php), limit rozmiaru i tylko wybrane pola do logu.
 */
class CspReportController extends Controller
{
    private const MAX_BYTES = 16384;

    public function __invoke(Request $request): Response
    {
        $raw = (string) $request->getContent();

        if ($raw === '' || strlen($raw) > self::MAX_BYTES) {
            return response()->noContent();
        }

        $payload = json_decode($raw, true);
        $report = is_array($payload) ? ($payload['csp-report'] ?? $payload[0]['body'] ?? $payload) : [];

        if (! is_array($report)) {
            return response()->noContent();
        }

        $pick = fn (string ...$keys) => collect($keys)
            ->map(fn (string $k) => $report[$k] ?? null)
            ->first(fn ($v) => is_string($v) && $v !== '');

        Log::channel('security')->warning('csp.violation', [
            'document' => Str::limit((string) $pick('document-uri', 'documentURL'), 300),
            'directive' => Str::limit((string) $pick('effective-directive', 'violated-directive', 'effectiveDirective'), 100),
            'blocked' => Str::limit((string) $pick('blocked-uri', 'blockedURL'), 300),
            'source' => Str::limit((string) $pick('source-file', 'sourceFile'), 300),
            'line' => $report['line-number'] ?? $report['lineNumber'] ?? null,
            'disposition' => $report['disposition'] ?? null,
        ]);

        return response()->noContent();
    }
}
