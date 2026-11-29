<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A company that pays WeIntegral for a Consultant's work. Added and renamed
 * only through App\Services\Workbook; never deleted.
 */
class Vendor extends Model
{
    protected $fillable = ['name'];
}
