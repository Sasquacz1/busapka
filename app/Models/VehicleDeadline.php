<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['type', 'due_date', 'due_km', 'remind_days_before'])]
class VehicleDeadline extends Model
{
    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'due_km' => 'integer',
            'remind_days_before' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
