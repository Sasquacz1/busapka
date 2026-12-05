<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Wpis dziennika audytu. Tylko do dopisywania: model odrzuca zmianę i usunięcie,
 * a w PostgreSQL dodatkowo blokują to wyzwalacze i uprawnienia roli bazy.
 *
 * @property int $id
 * @property \Illuminate\Support\Carbon $occurred_at
 * @property int|null $user_id
 * @property string|null $actor_label
 * @property string $event
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property string|null $ip
 * @property string|null $user_agent
 * @property array<string, mixed>|null $context
 */
class AuditLog extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'context' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Audit log entries are immutable.'));
        static::deleting(fn () => throw new LogicException('Audit log entries cannot be deleted.'));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
