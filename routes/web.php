<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\AccountStatusController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SignupController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomePageController;
use App\Http\Controllers\ManagementController;
use App\Http\Controllers\ResourceController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\Workbook\DefaultMarginRateController;
use App\Http\Controllers\Workbook\EntryMarginRateController;
use App\Http\Controllers\Workbook\MyWorkbookController;
use App\Http\Controllers\Workbook\VendorController;
use App\Http\Controllers\Workbook\WorkbookEntryController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group.
|
*/

/*
|--------------------------------------------------------------------------
| About Firm
|--------------------------------------------------------------------------
*/
Route::get('/', [HomePageController::class, 'indexAction'])->name('homePage');

Route::get('/about', [AboutController::class, 'aboutAction'])->name('aboutCompanyPage');

Route::get('/services', [AboutController::class, 'servicesAction'])->name('servicesPage');

Route::get('/industries', [AboutController::class, 'industriesAction'])->name('industriesPage');

Route::get('/terms-of-service', [AboutController::class, 'termsOfServiceAction'])->name('termsOfServicePage');

Route::get('/privacy-policy', [AboutController::class, 'privacyPolicyAction'])->name('privacyPolicyPage');

/*
|--------------------------------------------------------------------------
| Services We Provide
|--------------------------------------------------------------------------
*/
Route::get('/ai-agents', [ServiceController::class, 'aiAgentsAction'])->name('aiAgentsPage');

Route::get('/app-development', [ServiceController::class, 'appDevelopmentAction'])->name('appDevelopmentPage');

Route::get('/app-support', [ServiceController::class, 'appSupportAction'])->name('appSupportPage');

Route::get('/testing', [ServiceController::class, 'testingAction'])->name('testingPage');

Route::get('/devops', [ServiceController::class, 'devopsAction'])->name('devopsPage');

Route::get('/staffing', [ServiceController::class, 'staffingAction'])->name('staffingPage');

/*
|--------------------------------------------------------------------------
| Blog Posts
|--------------------------------------------------------------------------
*/
Route::get('/blog', function () {
    return redirect('https://blog.weintegral.com');
});

/*
|--------------------------------------------------------------------------
| Company Management
|--------------------------------------------------------------------------
*/
Route::get('/team', [ManagementController::class, 'teamAction'])->name('teamPage');

Route::get('/contact', [ManagementController::class, 'contactAction'])->name('contactPage');

Route::get('/marketing-data', [ManagementController::class, 'marketingSubmissionAction'])->name('marketingSubmissionPage');

Route::get('/data', [ManagementController::class, 'marketingDataAction'])->name('marketingDataPage');

/*
|--------------------------------------------------------------------------
| Useful Resources
|--------------------------------------------------------------------------
*/
Route::get('/resources', [ResourceController::class, 'indexAction'])->name('resourcePage');

Route::get('/mgmt-resources', [ResourceController::class, 'mgmtAction'])->name('mgmtResourcePage');

Route::get('/vendors', [ResourceController::class, 'vendorAction'])->name('vendorsPage');

Route::get('/job-portals', [ResourceController::class, 'jobPortalAction'])->name('jobPortalsPage');

Route::get('/client-list', [ResourceController::class, 'clientAction'])->name('clientListPage');

Route::get('/job-groups', [ResourceController::class, 'jobGroupsAction'])->name('jobGroupListPage');

/*
|--------------------------------------------------------------------------
| Signed-in Area
|--------------------------------------------------------------------------
|
| Fortify registers /login, /register, /forgot-password and the rest.
| Everything gated sits behind `approved`, which sends any User who isn't
| Approved to the account status page and nowhere else.
|
*/
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/account-status', AccountStatusController::class)->name('account.status');

    Route::middleware('approved')->group(function () {
        // The profile is where 2FA is set up, so it stays outside `two-factor`.
        Route::view('/profile', 'profile.show')->name('profile');

        // Users who must use 2FA (Platform Admins, holders of a Role that
        // requires it) are sent to the profile until it is on.
        Route::middleware('two-factor')->group(function () {
            Route::get('/dashboard', DashboardController::class)->name('dashboard');

            // Admin dashboard: Platform Admins only. Pages use layout/admin.blade.php.
            Route::middleware('platform-admin')->prefix('dashboard')->name('admin.')->group(function () {
                Route::get('/signups', [SignupController::class, 'index'])->name('signups.index');
                Route::get('/signups/{user}', [SignupController::class, 'show'])->name('signups.show');
                Route::post('/signups/{user}/approve', [SignupController::class, 'approve'])->name('signups.approve');
                Route::post('/signups/{user}/reject', [SignupController::class, 'reject'])->name('signups.reject');
                Route::post('/signups/{user}/return-to-pending', [SignupController::class, 'returnToPending'])->name('signups.return');

                Route::get('/users', [UserController::class, 'index'])->name('users.index');
                Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
                Route::post('/users/{user}/deactivate', [UserController::class, 'deactivate'])->name('users.deactivate');
                Route::post('/users/{user}/reactivate', [UserController::class, 'reactivate'])->name('users.reactivate');
                Route::post('/users/{user}/platform-admin', [UserController::class, 'grantPlatformAdmin'])->name('users.platform-admin.grant');
                Route::put('/users/{user}/roles', [UserController::class, 'updateRoles'])->name('users.roles');
                Route::delete('/users/{user}/platform-admin', [UserController::class, 'removePlatformAdmin'])->name('users.platform-admin.remove');

                Route::resource('permissions', PermissionController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
                Route::resource('roles', RoleController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
                Route::put('/roles/{role}/permissions', [RoleController::class, 'updatePermissions'])->name('roles.permissions');

                Route::get('/activity', [ActivityLogController::class, 'index'])->name('activity.index');
            });

            // Workbook: mixed audience, so access is per route by Permission.
            // Platform Admins pass every check through the Gate `before` hook.
            Route::prefix('dashboard')->name('workbook.')->group(function () {
                Route::middleware('can:workbook.manage')->group(function () {
                    Route::resource('vendors', VendorController::class)->only(['index', 'store', 'show', 'update']);
                });

                // My Workbook: a Consultant's own entries. Registered before any
                // /workbook/{entry} route so "mine" isn't taken for an entry.
                Route::get('/workbook/mine', MyWorkbookController::class)->middleware('can:workbook.view_own')->name('mine');

                // Workbook entries. Opening the Workbook and an entry's page needs
                // workbook.manage or workbook.delete (checked in the controller).
                Route::get('/workbook', [WorkbookEntryController::class, 'index'])->name('entries.index');
                Route::post('/workbook', [WorkbookEntryController::class, 'store'])->middleware('can:workbook.manage')->name('entries.store');
                Route::get('/workbook/{entry}/edit', [WorkbookEntryController::class, 'edit'])->whereNumber('entry')->name('entries.edit');
                Route::put('/workbook/{entry}', [WorkbookEntryController::class, 'update'])->whereNumber('entry')->middleware('can:workbook.manage')->name('entries.update');
                Route::delete('/workbook/{entry}', [WorkbookEntryController::class, 'destroy'])->whereNumber('entry')->middleware('can:workbook.delete')->name('entries.destroy');

                // Margin rates: Platform Admin only, always.
                Route::middleware('platform-admin')->group(function () {
                    Route::get('/margin-rate', [DefaultMarginRateController::class, 'edit'])->name('margin-rate.edit');
                    Route::put('/margin-rate', [DefaultMarginRateController::class, 'update'])->name('margin-rate.update');
                    Route::put('/workbook/{entry}/margin-rate', [EntryMarginRateController::class, 'update'])->name('entries.margin-rate');
                });
            });
        });
    });
});

/*
|--------------------------------------------------------------------------
| Redirects
|--------------------------------------------------------------------------
*/
Route::get('/apps', function () {
    return redirect('https://lnk.bio/weintegral');
});

/*
|--------------------------------------------------------------------------
| Removed Surfaces
|--------------------------------------------------------------------------
|
| These paths once served SendPortal and the Orchid admin panel. They
| return 404 rather than falling through to the home page redirect, so the
| removal is explicit.
|
*/
Route::any('/sendportal/{path?}', function () {
    abort(404);
})->where('path', '.*');

Route::any('/admin/{path?}', function () {
    abort(404);
})->where('path', '.*');

/*
|--------------------------------------------------------------------------
| Removed Pages
|--------------------------------------------------------------------------
|
| The Career section and the Clients showcase were removed. Their old URLs
| permanently redirect home so search engines drop them and inbound links
| still land somewhere useful.
|
*/
Route::permanentRedirect('/clients', '/');

Route::get('/career/{path?}', function () {
    return redirect()->route('homePage', [], 301);
})->where('path', '.*');

/*
|--------------------------------------------------------------------------
| Fallback
|--------------------------------------------------------------------------
*/
Route::fallback(function () {
    return redirect()->route('homePage');
});
