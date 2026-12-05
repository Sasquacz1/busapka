<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['type', 'number', 'valid_until'])]
#[Hidden(['number', 'file_path'])]
class DriverDocument extends Model
{
    protected function casts(): array
    {
        return [
            'number' => 'encrypted',
            'valid_until' => 'date',
        ];
    }

    /** @return BelongsTo<Driver, $this> */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }
}
