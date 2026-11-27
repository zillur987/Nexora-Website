# Step 3 — Admin Dashboard, User Management & Role Permissions

This package is designed as the next step after `software-firm-laravel13-step-02.zip`.
It preserves Step 2's web-based Sanctum session login/logout routes and adds protected
API endpoints for dashboard statistics, user CRUD, and role/permission management.

## Before installing
1. Back up your project.
2. Extract this ZIP into the Laravel project root and merge folders.
3. Review same-name files before replacing them.
4. This package assumes Step 1 provides `PublicLayout.vue`, `HomeView.vue`,
   `LoginView.vue`, `NotFoundView.vue`, the Pinia `app` store, and the existing CSS.

## Install
```powershell
php artisan migrate
php artisan optimize:clear
php artisan route:list --path=api/v1
```
In a separate terminal:
```powershell
npm run dev
```
If Laravel is not running:
```powershell
php artisan serve
```

Add this import to `resources/css/app.css`:
```css
@import './step-3.css';
```
Place CSS imports before other CSS rules if your build requires it.

## Routes added
- GET `/api/v1/dashboard`
- GET/POST `/api/v1/users`
- GET/PUT/DELETE `/api/v1/users/{user}`
- GET/POST `/api/v1/roles`
- GET/PUT/DELETE `/api/v1/roles/{role}`
- GET `/api/v1/permissions`

All endpoints require `auth:sanctum` and the relevant permission middleware.
The login and logout routes from Step 2 remain in `routes/web.php`; do not move them
into `routes/api.php`.

## Permissions
Step 2's `RolePermissionSeeder` already creates the dashboard, users and roles
permissions used here. Re-run `php artisan db:seed --class=RolePermissionSeeder`
if needed.

## Notes
- User deletion is a soft operational action: the account is deactivated (`is_active = false`)
  rather than permanently deleted.
- The `is_active` migration adds a boolean column. If that column already exists,
  remove this migration before running `php artisan migrate`.
- This package does not overwrite `bootstrap/app.php`, `routes/web.php`, your auth store,
  or the Step 2 login controller.
- If your project has customized `User.php`, merge the `is_active` fillable/cast changes
  instead of replacing custom code.
