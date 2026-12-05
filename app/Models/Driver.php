<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kierowca. Pola wrażliwe są szyfrowane kluczem aplikacji (APP_KEY) i ukryte
 * przy serializacji — pokazuje je tylko widok, który przeszedł polityce viewSensitive.
 *
 * @property string|null $pesel
 * @property string|null $phone
 * @property string|null $bank_account
 */
#[Fillable(['internal_number', 'first_name', 'last_name', 'email', 'phone', 'employment_type', 'status', 'employed_since', 'employed_until'])]
#[Hidden(['pesel', 'pesel_hash', 'bank_account', 'phone'])]
class Driver extends Model
{
    protected function casts(): array
    {
        return [
            'phone' => 'encrypted',
            'pesel' => 'encrypted',
            'bank_account' => 'encrypted',
            'employed_since' => 'date',
            'employed_until' => 'date',
        ];
    }

    /**
     * Ustawia PESEL razem ze skrótem do wyszukiwania (HMAC kluczem aplikacji, nie sam SHA).
     */
    public function setPesel(?string $pesel): void
    {
        $normalized = $pesel === null ? null : preg_replace('/\D/', '', $pesel);

        $this->forceFill([
            'pesel' => $normalized,
            'pesel_hash' => $normalized ? self::peselHash($normalized) : null,
        ]);
    }

    public static function peselHash(string $pesel): string
    {
        return hash_hmac('sha256', $pesel, (string) config('app.key'));
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<DriverDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(DriverDocument::class);
    }

    /** @return HasMany<Earning, $this> */
    public function earnings(): HasMany
    {
        return $this->hasMany(Earning::class);
    }
}
