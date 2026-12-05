<?php

namespace App\Listeners;

use App\Http\Middleware\EnforceAbsoluteSessionTimeout;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Str;

/**
 * Zapis zdarzeń logowania do dziennika audytu.
 * Nigdy nie zapisujemy hasła ani kodów — przy nieudanej próbie tylko adres e-mail.
 */
class RecordAuthenticationEvents
{
    public function onLogin(Login $event): void
    {
        $user = $event->user;

        if (request()->hasSession()) {
            request()->session()->put(EnforceAbsoluteSessionTimeout::SESSION_KEY, now()->getTimestamp());
        }

        if ($user instanceof User) {
            $user->forceFill(['last_login_at' => now()])->saveQuietly();
            Audit::record('auth.login', $user, ['remember' => $event->remember], $user);
        }
    }

    public function onLogout(Logout $event): void
    {
        if ($event->user instanceof User) {
            Audit::record('auth.logout', $event->user, [], $event->user);
        }
    }

    public function onFailed(Failed $event): void
    {
        $email = Str::lower((string) ($event->credentials['email'] ?? ''));

        Audit::record('auth.failed', null, ['email' => Str::limit($email, 160)]);
    }

    public function onLockout(Lockout $event): void
    {
        Audit::record('auth.lockout', null, [
            'email' => Str::limit(Str::lower((string) $event->request->input('email', '')), 160),
        ]);
    }

    public function onPasswordReset(PasswordReset $event): void
    {
        if ($event->user instanceof User) {
            Audit::record('auth.password_reset', $event->user, [], $event->user);
        }
    }

    /**
     * Zdarzenia Fortify związane z 2FA. Nazwy klas są sprawdzane w czasie działania,
     * żeby zmiana w pakiecie nie wyłączyła aplikacji.
     *
     * @return array<string, string>
     */
    public static function fortifyEvents(): array
    {
        return [
            'Laravel\Fortify\Events\TwoFactorAuthenticationEnabled' => 'auth.2fa_enabled',
            'Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed' => 'auth.2fa_confirmed',
            'Laravel\Fortify\Events\TwoFactorAuthenticationDisabled' => 'auth.2fa_disabled',
            'Laravel\Fortify\Events\RecoveryCodesGenerated' => 'auth.recovery_codes_generated',
            'Laravel\Fortify\Events\RecoveryCodeReplaced' => 'auth.recovery_code_used',
            'Laravel\Fortify\Events\TwoFactorAuthenticationFailed' => 'auth.2fa_failed',
        ];
    }

    /**
     * @return array<class-string, string>
     */
    public function subscribe(Dispatcher $events): array
    {
        foreach (self::fortifyEvents() as $class => $auditEvent) {
            if (class_exists($class)) {
                $events->listen($class, function (object $event) use ($auditEvent): void {
                    $user = property_exists($event, 'user') && $event->user instanceof User ? $event->user : null;
                    Audit::record($auditEvent, $user, [], $user);
                });
            }
        }

        return [
            Login::class => 'onLogin',
            Logout::class => 'onLogout',
            Failed::class => 'onFailed',
            Lockout::class => 'onLockout',
            PasswordReset::class => 'onPasswordReset',
        ];
    }
}
