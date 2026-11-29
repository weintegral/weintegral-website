<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A Platform Admin-defined Role: a unique name, a description, a "requires 2FA" flag
 * and the Permissions it holds. Users hold zero or more Roles. Changed only
 * through App\Services\AccessControl.
 *
 * @property string $name
 * @property string $description
 * @property bool $requires_two_factor
 */
class Role extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'requires_two_factor' => 'boolean',
    ];

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }
}
