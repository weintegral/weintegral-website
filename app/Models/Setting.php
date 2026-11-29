<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One site-wide value a Platform Admin changes, stored as a string under a
 * key. A missing row means the default the owning code defines. Written
 * only through the service that owns the key (App\Services\Workbook for
 * the default Margin rate).
 *
 * @property string $key
 * @property string $value
 */
class Setting extends Model
{
    public const DEFAULT_MARGIN_RATE = 'workbook.default_margin_rate';

    protected $guarded = ['id'];

    /**
     * The stored value for a key, or null when none is set.
     */
    public static function valueOf(string $key): ?string
    {
        return static::where('key', $key)->value('value');
    }
}
