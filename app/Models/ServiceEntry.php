<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['deadline_id', 'type', 'performed_on', 'mileage_km', 'workshop', 'cost_grosze', 'description'])]
class ServiceEntry extends Model
{
    protected function casts(): array
    {
        return [
            'performed_on' => 'date',
            'mileage_km' => 'integer',
            'cost_grosze' => 'integer',
        ];
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /** @return BelongsTo<VehicleDeadline, $this> */
    public function deadline(): BelongsTo
    {
        return $this->belongsTo(VehicleDeadline::class);
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
