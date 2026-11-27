# Step 4 — Website CMS foundation: Site Settings + Services

Built on top of `software-firm-laravel13-step-03`. It follows the same conventions:
`routes/api.php` under `/api/v1`, `auth:sanctum` + `permission:<slug>` middleware,
`{ success, message, data }` responses, Pinia `auth.can()`, and the `s3-*` admin UI.

## What you get
- **Services** admin module: list, search, status filter, pagination, create/edit drawer
  (image upload, features, SEO fields), show/hide toggle, up/down ordering, delete.
- **Site settings** admin module: General, Contact, Social, SEO (schema driven).
- **Public API** (cached, throttled): `GET /api/v1/site/settings`, `/site/services`, `/site/services/{slug}`.
- **Public website pieces**: `ServicesSection.vue` (matches the Nexora theme) and a
  `ServiceDetailView.vue` page with per-service SEO title/description.
- 12 seeded services (your 6 + UI/UX, e-commerce, cloud & DevOps, QA, IT consulting, support).

## Install
1. Back up, then extract into the Laravel project root and merge folders.
   Review same-name files before replacing: `routes/api.php`, `resources/js/router/index.js`,
   `resources/js/layouts/AdminLayout.vue` (these are your Step 3 files + the CMS additions).
2. Register the provider in `bootstrap/providers.php`:
   ```php
   App\Providers\CmsServiceProvider::class,
   ```
3. ```powershell
   php artisan storage:link
   php artisan migrate
   php artisan db:seed --class=Database\\Seeders\\CmsDatabaseSeeder
   php artisan optimize:clear
   php artisan route:list --path=api/v1
   php artisan test --filter=ServiceApiTest
   ```
4. Add to `resources/css/app.css`: `@import './step-4.css';`
5. In `HomeView.vue`, replace the static services block with
   `<ServicesSection />` (`import ServicesSection from '../../components/public/ServicesSection.vue'`).
   Use `:limit="6"` if you only want the featured six on the home page.
6. `npm run dev`, then sign in as super admin. **Services** and **Site settings** appear in the sidebar.

## Permissions (added by `CmsPermissionSeeder`)
`services.view|create|edit|delete`, `settings.view|edit` — group "Services" / "Settings".
`super-admin` gets them automatically; roles listed in `config/cms.php → admin_role_slugs`
(default `admin`) are granted them by the seeder. Others: tick them in Roles & permissions.

## Notes
- If your `permissions` table has extra required columns, add them in `CmsPermissionSeeder`.
- `lib/cmsApi.js` uses your existing `lib/api` instance, so base URL / CSRF handling stay unchanged.
- Ordering swaps a service with its neighbour, so it stays correct across pages.
- Services soft-delete; the public cache is cleared on every change (`CMS_CACHE_ENABLED=false` disables it).
