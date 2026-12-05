<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Listeners\RecordAuthenticationEvents;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();

        Event::subscribe(RecordAuthenticationEvents::class);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // Produkcja: zakaz migrate:fresh, db:wipe itp.
        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        // Poza produkcją: błąd przy leniwym ładowaniu relacji i przy cichym gubieniu atrybutów.
        Model::shouldBeStrict(! app()->isProduction());

        // Cały ruch zewnętrzny przychodzi przez HTTPS (Cloudflare), także gdy do nginx trafia HTTP z tunelu.
        if (app()->isProduction()) {
            URL::forceScheme('https');
        }

        // Hasła: min. 12 znaków; w produkcji dodatkowo różne typy znaków i sprawdzenie w bazie wycieków
        // (Have I Been Pwned, k-anonimowość — wysyłany jest tylko fragment skrótu).
        Password::defaults(fn (): Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : Password::min(12),
        );
    }

    /**
     * Każde uprawnienie jest bramką (Gate). Nie ma Gate::before ani "superadmina":
     * właściciel ma komplet uprawnień, bo tak mówi macierz ról, a nie wyjątek w kodzie.
     */
    protected function configureAuthorization(): void
    {
        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user): bool => $user->hasPermission($permission));
        }
    }
}
