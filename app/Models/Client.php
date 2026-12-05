<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'vat_id', 'country', 'address', 'email', 'phone', 'source', 'payment_days', 'notes'])]
class Client extends Model
{
    protected function casts(): array
    {
        return [
            'payment_days' => 'integer',
        ];
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
