# Step 2 — Authentication & RBAC

Overlay this ZIP onto your Step 1 Laravel 13 + Vue project. Back up same-named files first.

## Install
```powershell
php artisan install:api
npm install
```
If `install:api` was already run in Step 1, keep the existing setup.

## Manual framework configuration
In `bootstrap/app.php`, inside the existing `withMiddleware` callback, add:
```php
$middleware->statefulApi();
$middleware->alias([
    'permission' => \App\Http\Middleware\CheckPermission::class,
]);
```
If an alias array already exists, add `permission` to it instead of creating a second alias call.

In `database/seeders/DatabaseSeeder.php`, add inside `run()`:
```php
$this->call(\Database\Seeders\RolePermissionSeeder::class);
```
Keep existing seeder calls.

Set `.env`:
```env
APP_URL=http://127.0.0.1:8000
SESSION_DRIVER=database
SESSION_LIFETIME=120
```
Use the same hostname consistently; do not mix localhost and 127.0.0.1.

If the sessions table is missing:
```powershell
php artisan make:session-table
```
Then:
```powershell
php artisan migrate
php artisan db:seed
php artisan optimize:clear
```

Run:
```powershell
php artisan serve
```
In another terminal:
```powershell
npm run dev
```
Open `/login`.

## Demo credentials
Email: `admin@example.com`
Password: `ChangeMe123!`

Change the password immediately. These are development-only credentials. Do not deploy them.

## Included
Sanctum cookie/session SPA authentication, protected Vue routes, login/logout, user profile endpoint, roles and permissions tables/relationships, permission middleware, demo Super Admin seed, and read-only user/role API endpoints.

This step is the security foundation. Full CRUD screens and role/permission assignment UI are subsequent modules.

## Add the Step 2 styles

At the bottom of `resources/css/app.css`, add:
```css
@import './step-2.css';
```
Keep this import before any CSS rules if your build setup requires all imports to appear first; otherwise move the contents of `step-2.css` into the end of your existing stylesheet.
