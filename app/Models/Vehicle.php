<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['registration', 'internal_number', 'make', 'model', 'vin', 'production_year', 'status', 'mileage_km', 'notes'])]
class Vehicle extends Model
{
    protected function casts(): array
    {
        return [
            'production_year' => 'integer',
            'mileage_km' => 'integer',
            'retired_at' => 'datetime',
        ];
    }

    /** @return HasMany<VehicleDeadline, $this> */
    public function deadlines(): HasMany
    {
        return $this->hasMany(VehicleDeadline::class);
    }

    /** @return HasMany<ServiceEntry, $this> */
    public function serviceEntries(): HasMany
    {
        return $this->hasMany(ServiceEntry::class);
    }

    /** @return HasMany<MileageReading, $this> */
    public function mileageReadings(): HasMany
    {
        return $this->hasMany(MileageReading::class);
    }

    /** @return HasMany<Defect, $this> */
    public function defects(): HasMany
    {
        return $this->hasMany(Defect::class);
    }

    /** @return HasMany<VehicleAssignment, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(VehicleAssignment::class);
    }
}
