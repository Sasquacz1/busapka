<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Zakłada konto (rejestracja w aplikacji jest wyłączona).
 * Konto dostaje losowe hasło, którego nikt nie zna, a użytkownik ustawia własne
 * przez jednorazowy link (ważny tyle, ile "expire" w config/auth.php — domyślnie 60 min).
 * Po pierwszym logowaniu aplikacja wymusi włączenie 2FA.
 *
 * Przykład: php artisan busapka:create-user anna@firma.pl --name="Anna Kowalska" --role=owner
 */
class CreateUserCommand extends Command
{
    protected $signature = 'busapka:create-user
        {email : Adres e-mail}
        {--name= : Imię i nazwisko}
        {--role=fleet : owner|techadmin|fleet|billing}
        {--send : Wyślij link e-mailem zamiast wypisywać go w terminalu}';

    protected $description = 'Zakłada konto użytkownika i tworzy jednorazowy link do ustawienia hasła';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Nieprawidłowy adres e-mail.');

            return self::FAILURE;
        }

        $role = Role::tryFrom((string) $this->option('role'));

        if ($role === null) {
            $this->error('Nieznana rola. Dostępne: '.implode(', ', array_map(fn (Role $r) => $r->value, Role::cases())));

            return self::FAILURE;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->error('Konto z tym adresem już istnieje.');

            return self::FAILURE;
        }

        $name = (string) ($this->option('name') ?: $this->ask('Imię i nazwisko'));

        $user = new User([
            'name' => $name,
            'email' => $email,
            'password' => Str::password(64),
        ]);
        $user->forceFill([
            'role' => $role,
            'is_active' => true,
            // Adres potwierdza ustawienie hasła przez link wysłany/przekazany tej osobie.
            'email_verified_at' => now(),
        ])->save();

        Audit::record('user.created', $user, ['role' => $role->value, 'via' => 'console']);

        if ($this->option('send')) {
            Password::broker()->sendResetLink(['email' => $email]);
            $this->info("Konto założone ({$role->label()}). Link do ustawienia hasła wysłano na {$email}.");

            return self::SUCCESS;
        }

        $token = Password::broker()->createToken($user);
        $url = route('password.reset', ['token' => $token, 'email' => $email]);

        $this->info("Konto założone ({$role->label()}).");
        $this->warn('Jednorazowy link do ustawienia hasła (przekaż tylko tej osobie, nie wklejaj na czatach):');
        $this->line($url);

        return self::SUCCESS;
    }
}
