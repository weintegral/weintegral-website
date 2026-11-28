<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A Platform Admin-defined Permission. Its key (lowercase dotted, e.g. payroll.edit)
 * is what code checks and is locked after creation; only the description
 * can change. Created, edited and deleted only through App\Services\AccessControl.
 *
 * @property string $key
 * @property string $description
 */
class Permission extends Model
{
    /** Two or more lowercase segments (letters, digits, underscores) separated by dots, e.g. payroll.edit. */
    public const KEY_FORMAT = '/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)+$/';

    protected $guarded = ['id'];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    /**
     * Whether code checks this key, i.e. it is listed in config('permissions.in_use').
     */
    public function isInUse(): bool
    {
        return in_array($this->key, config('permissions.in_use', []), true);
    }
}
