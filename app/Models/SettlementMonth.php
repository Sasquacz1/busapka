<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $period RRRR-MM
 * @property string $status open|closed
 */
class SettlementMonth extends Model
{
    protected $guarded = ['id', 'status', 'closed_at', 'closed_by'];

    protected function casts(): array
    {
        return [
            'closed_at' => 'datetime',
        ];
    }

    public static function isClosed(string $period): bool
    {
        return static::query()->where('period', $period)->where('status', 'closed')->exists();
    }
}
