<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Zlecenie transportowe. Stawka (rate_minor) jest ukryta przy serializacji;
 * pokazuje ją tylko widok dla użytkownika z polityką viewFinancials.
 */
#[Fillable([
    'number', 'client_id', 'client_name', 'source', 'status',
    'load_place', 'load_country', 'load_date', 'load_from', 'load_to',
    'unload_place', 'unload_country', 'unload_date', 'unload_from', 'unload_to',
    'cargo', 'weight_kg', 'pallets', 'distance_km', 'rate_minor', 'currency', 'payment_days',
    'vehicle_id', 'driver_id',
])]
#[Hidden(['rate_minor'])]
class Order extends Model
{
    protected function casts(): array
    {
        return [
            'load_date' => 'date',
            'unload_date' => 'date',
            'weight_kg' => 'integer',
            'pallets' => 'integer',
            'distance_km' => 'integer',
            'rate_minor' => 'integer',
            'payment_days' => 'integer',
            'imported_by_ai' => 'boolean',
        ];
    }

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /** @return BelongsTo<Driver, $this> */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /** @return HasMany<OrderNote, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(OrderNote::class);
    }
}
