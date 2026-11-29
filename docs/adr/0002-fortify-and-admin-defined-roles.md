# Fortify with Blade views, and admin-defined Roles and Permissions on our own tables

Partly supersedes 0001, which left the site with no login UI and no admin panel.

We need signup with admin approval, and an admin dashboard where a Platform Admin defines Roles and Permissions from nothing. We use Laravel Fortify (headless) with Blade views in the site's existing styling. We don't use a Laravel starter kit, because those are Inertia SPAs that would take over a frontend built from Blade plus React islands. Roles, Permissions and their assignments live in a few tables of our own and are checked through Laravel Gates, so code protects a feature with `can('<permission-key>')`. We don't use Spatie `laravel-permission`, which does the same job, because we want to stay on first-party Laravel packages and the model is small: Users hold many Roles, Roles hold many Permissions, and there are no grants to individual Users.

Platform Admin is a flag on the User, not a Role. That way the dashboard is reachable before any Role exists, and admins can't strip their own access by editing Roles. A Gate `before` hook grants Platform Admins everything.

## Consequences

- A Permission does nothing until code checks its key. Keys can't be changed after creation, and a Permission still referenced in code can't be deleted, because either change would silently unprotect a feature.
- The first Platform Admin is created with an artisan command.
- Moving to Spatie later means migrating our tables into its schema. That's feasible but not free.
