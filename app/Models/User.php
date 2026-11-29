<?php

namespace App\Models;

use App\Enums\AccountStatus;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * Lifecycle state and the Platform Admin flag are deliberately not
     * mass assignable: only App\Services\AccessControl changes them.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes excluded from the model's JSON form.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'status' => AccountStatus::class,
        'is_platform_admin' => 'boolean',
        'session_version' => 'integer',
    ];

    public function isApproved(): bool
    {
        return $this->status === AccountStatus::Approved;
    }

    /**
     * Whether this User must have two-factor authentication on before using
     * routes behind the `two-factor` middleware: Platform Admins, and anyone
     * holding a Role marked "requires 2FA".
     */
    public function requiresTwoFactor(): bool
    {
        return $this->is_platform_admin
            || $this->roles()->where('requires_two_factor', true)->exists();
    }

    /**
     * Users with the Platform Admin flag, whatever their lifecycle state.
     */
    public function scopePlatformAdmins(Builder $query): void
    {
        $query->where('is_platform_admin', true);
    }

    /**
     * Approved Users: those who can sign in and be a Workbook entry's Consultant.
     */
    public function scopeApproved(Builder $query): void
    {
        $query->where('status', AccountStatus::Approved);
    }

    /**
     * The Roles this User holds. Assigned only through App\Services\AccessControl.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }
}
