<?php

namespace App\Enums;

/**
 * The kinds of access change the activity log records. Add a case for each
 * new domain operation in App\Services\AccessControl.
 */
enum ActivityAction: string
{
    case UserApproved = 'user.approved';
    case UserRejected = 'user.rejected';
    case UserReturnedToPending = 'user.returned_to_pending';
    case PermissionCreated = 'permission.created';
    case PermissionUpdated = 'permission.updated';
    case PermissionDeleted = 'permission.deleted';
    case UserDeactivated = 'user.deactivated';
    case UserReactivated = 'user.reactivated';
    case PlatformAdminGranted = 'user.platform_admin_granted';
    case PlatformAdminRemoved = 'user.platform_admin_removed';

    public function label(): string
    {
        return match ($this) {
            self::UserApproved => 'Approved',
            self::UserRejected => 'Rejected',
            self::UserReturnedToPending => 'Moved back to Pending',
            self::PermissionCreated => 'Permission created',
            self::PermissionUpdated => 'Permission edited',
            self::PermissionDeleted => 'Permission deleted',
            self::UserDeactivated => 'Deactivated',
            self::UserReactivated => 'Reactivated',
            self::PlatformAdminGranted => 'Made Platform Admin',
            self::PlatformAdminRemoved => 'Removed as Platform Admin',
        };
    }
}
