<?php

namespace App\Enums;

/**
 * The kinds of change the activity log records. Add a case for each new
 * domain operation in App\Services\AccessControl or App\Services\Workbook.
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
    case RoleCreated = 'role.created';
    case RoleUpdated = 'role.updated';
    case RoleTwoFactorRequired = 'role.two_factor_required';
    case RoleTwoFactorNotRequired = 'role.two_factor_not_required';
    case RolePermissionsChanged = 'role.permissions_changed';
    case RoleDeleted = 'role.deleted';
    case UserRolesChanged = 'user.roles_changed';
    case VendorAdded = 'vendor.added';
    case VendorRenamed = 'vendor.renamed';
    case WorkbookEntryAdded = 'workbook_entry.added';
    case WorkbookEntryUpdated = 'workbook_entry.updated';
    case WorkbookEntryDeleted = 'workbook_entry.deleted';
    case DefaultMarginRateChanged = 'setting.default_margin_rate_changed';
    case WorkbookEntryMarginRateChanged = 'workbook_entry.margin_rate_changed';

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
            self::RoleCreated => 'Role created',
            self::RoleUpdated => 'Role edited',
            self::RoleTwoFactorRequired => 'Role now requires 2FA',
            self::RoleTwoFactorNotRequired => 'Role no longer requires 2FA',
            self::RolePermissionsChanged => 'Role Permissions changed',
            self::RoleDeleted => 'Role deleted',
            self::UserRolesChanged => 'Roles changed',
            self::VendorAdded => 'Vendor added',
            self::VendorRenamed => 'Vendor renamed',
            self::WorkbookEntryAdded => 'Workbook entry added',
            self::WorkbookEntryUpdated => 'Workbook entry edited',
            self::WorkbookEntryDeleted => 'Workbook entry deleted',
            self::DefaultMarginRateChanged => 'Default Margin rate changed',
            self::WorkbookEntryMarginRateChanged => 'Margin rate changed',
        };
    }
}
