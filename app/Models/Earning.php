<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Pozycja rozliczenia kierowcy. Niezmienialna: poprawka = nowa pozycja z corrects_id.
 *
 * @property int $amount_grosze
 * @property string $period
 */
#[Fillable(['driver_id', 'period', 'kind', 'description', 'amount_grosze', 'source', 'order_id', 'corrects_id', 'idempotency_key'])]
class Earning extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'amount_grosze' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Earnings are immutable; add a correcting entry.'));
        static::deleting(fn () => throw new LogicException('Earnings cannot be deleted; add a correcting entry.'));
    }

    /** @return BelongsTo<Driver, $this> */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /** @return BelongsTo<Earning, $this> */
    public function corrects(): BelongsTo
    {
        return $this->belongsTo(Earning::class, 'corrects_id');
    }
}
