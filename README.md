# Nexora Digital — Step 2: CMS foundation (Site Settings + Services)

Turns the starter content of the website into admin-managed content and adds the
first real admin modules. Later steps (portfolio, blog, testimonials, contact
inbox, team, FAQ, pages/SEO) reuse exactly the same pattern.

## What is inside
Backend: migrations, models, repository interfaces + Eloquent implementations,
service layer (`ServiceCatalog`, `SiteSettingService`), Form Requests, API
Resources, thin controllers, cached public API, seeders, feature tests.

Frontend (`resources/js/cms`): axios layer, composables, admin pages
(Services list + drawer form, Site settings), and the public `ServicesSection.vue`
matching your current Nexora theme.

## Install (5 minutes)
1. Unzip into the Laravel project root (merge folders).
2. Register the provider in `bootstrap/providers.php`:
   ```php
   return [
       App\Providers\AppServiceProvider::class,
       App\Providers\CmsServiceProvider::class,
   ];
   ```
3. `php artisan storage:link`
4. `php artisan migrate`
5. `php artisan db:seed --class=Database\\Seeders\\CmsDatabaseSeeder`
   (creates permissions, grants them to the roles in `config/cms.php → admin_roles`,
   seeds 12 services + company settings)
6. If you do not use Sanctum, change `admin_middleware` in `config/cms.php`.
7. Run `php artisan test --filter=ServiceApiTest`.

## Wire the frontend
Admin router (inside your existing authenticated admin layout):
```js
{ path: 'cms/services', name: 'cms.services', component: () => import('@/cms/admin/pages/ServicesIndex.vue'), meta: { permission: 'services.view' } },
{ path: 'cms/settings', name: 'cms.settings', component: () => import('@/cms/admin/pages/SiteSettingsPage.vue'), meta: { permission: 'settings.manage' } },
```
(Adjust the `@/` alias to wherever you put `resources/js`.) Add two sidebar links.

Public router:
```js
{ path: '/services/:slug', name: 'service.show', component: () => import('@/pages/ServiceDetail.vue') }
```
(`ServiceDetail.vue` is part of Step 3 — until then the cards link to a route you can
point at any placeholder.) Replace your static services block with:
```vue
<ServicesSection />
```

## API
Public (cached, throttled): `GET /api/v1/site/settings`, `/site/services`, `/site/services/{slug}`
Admin: `/api/v1/admin/cms/services` (CRUD, `POST reorder`, `PATCH {id}/toggle`),
`/api/v1/admin/cms/settings` (`GET`, `PUT {group}`)

## Design notes
- Controllers only translate HTTP; rules live in Form Requests, logic in services,
  queries in repositories behind interfaces (Dependency Inversion).
- New setting = one line in `config/cms.php` (Open/Closed).
- Public resources never leak admin-only fields; cache is invalidated on every write.
