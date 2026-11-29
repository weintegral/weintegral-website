<?php

namespace App\Models;

use App\Enums\ActivityAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use LogicException;

/**
 * One entry in the append-only activity log. Written only by
 * App\Services\AccessControl and App\Services\Workbook through record();
 * never updated or deleted.
 *
 * @property ActivityAction $action
 */
class ActivityLogEntry extends Model
{
    protected $table = 'activity_log';

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = [
        'action' => ActivityAction::class,
        'details' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * Whether a system actor (such as an artisan command) made this entry,
     * rather than a User.
     */
    public function bySystem(): bool
    {
        return $this->actor_id === null;
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Activity log entries are append-only.'));
        static::deleting(fn () => throw new LogicException('Activity log entries are append-only.'));
    }

    /**
     * Append one entry. The actor is the User who made the change, or a
     * system actor's name (such as "artisan") with no actor id. The subject
     * is any model (User, Role, Permission, Vendor); its type is the
     * singular table name and its name is snapshotted from `name`, or `key`
     * for models without a name, unless $subjectName is given.
     */
    public static function record(
        User|string $actor,
        ActivityAction $action,
        Model $subject,
        array $details = [],
        ?string $subjectName = null,
    ): self {
        return static::create([
            'actor_id' => $actor instanceof User ? $actor->getKey() : null,
            'actor_name' => $actor instanceof User ? $actor->name : $actor,
            'action' => $action,
            'subject_type' => Str::singular($subject->getTable()),
            'subject_id' => $subject->getKey(),
            'subject_name' => $subjectName ?? $subject->getAttribute('name') ?? $subject->getAttribute('key'),
            'details' => $details ?: null,
        ]);
    }
}
