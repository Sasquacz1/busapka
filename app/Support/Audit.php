<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Jedno miejsce zapisu do dziennika audytu.
 * Nigdy nie zapisuje haseł, tokenów, kodów ani treści dokumentów:
 * klucze kontekstu pasujące do listy wrażliwych są zastępowane znacznikiem.
 */
final class Audit
{
    private const SENSITIVE_KEYS = [
        'password', 'password_confirmation', 'current_password', 'token', 'secret', 'code',
        'recovery_code', 'two_factor', 'otp', 'pesel', 'bank_account', 'document', 'content',
        'authorization', 'cookie', 'session', 'api_key', 'key',
    ];

    /**
     * @param  array<string, mixed>  $context
     */
    public static function record(string $event, ?Model $subject = null, array $context = [], ?User $actor = null): AuditLog
    {
        $actor ??= Auth::user();
        $request = app()->runningInConsole() ? null : request();

        return AuditLog::create([
            'occurred_at' => now(),
            'user_id' => $actor?->getKey(),
            'actor_label' => $actor?->name ?? (app()->runningInConsole() ? 'console' : 'system'),
            'event' => Str::limit($event, 64, ''),
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'ip' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 255, '') : null,
            'context' => $context === [] ? null : self::sanitize($context),
        ]);
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public static function sanitize(array $context): array
    {
        $clean = [];

        foreach ($context as $key => $value) {
            $lower = Str::lower((string) $key);
            $isSensitive = collect(self::SENSITIVE_KEYS)->contains(fn (string $k) => str_contains($lower, $k));

            if ($isSensitive) {
                $clean[$key] = '[redacted]';
            } elseif (is_array($value)) {
                $clean[$key] = self::sanitize($value);
            } elseif (is_string($value)) {
                $clean[$key] = Str::limit($value, 500);
            } else {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }
}
