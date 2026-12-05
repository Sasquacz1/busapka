<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['mileage_km', 'read_on', 'correction_reason'])]
class MileageReading extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'mileage_km' => 'integer',
            'read_on' => 'date',
        ];
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
