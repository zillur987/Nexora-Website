# Software Firm Website — Step 1 Foundation

This is an overlay package for an existing fresh Laravel 13 installation.
Architecture: Laravel (API + SPA delivery) + Vue 3 + Vue Router + Pinia + Axios.

## 1. Before copying these files

From your Laravel project root, run:

```powershell
php artisan install:api
npm install vue@^3 vue-router@^4 pinia@^3 axios
```

`install:api` installs/configures Laravel Sanctum and creates the API route infrastructure.
If you already ran it, do not run it again unless Laravel specifically asks you to.

## 2. Copy the ZIP contents

Extract this ZIP into your Laravel project root and allow it to merge folders.
The archive contains only the files for this step. Back up any same-named files first.

## 3. Run

```powershell
npm install
php artisan optimize:clear
php artisan serve
```

In a second terminal:

```powershell
npm run dev
```

Open `http://127.0.0.1:8000`.

## 4. Verify

- `/` — public website starter page
- `/admin` — admin panel starter shell
- `/api/v1/health` — API health endpoint

## 5. What this step establishes

- Vue SPA bootstrapping inside Laravel
- Vue Router with public/admin route separation
- Pinia state management foundation
- Central Axios API client
- Versioned API route foundation
- Responsive public and admin layout shells
- Shared design tokens and reusable UI styles

## Important

This step intentionally does not implement login, roles, permissions, CRUD modules,
database tables, or production content. Those will be implemented in later steps.
Do not expose the admin routes as secured functionality until authentication and
authorization are added in Step 2.

## Project structure after Step 1

```text
app/
bootstrap/
resources/
  css/app.css
  js/
    app.js
    App.vue
    lib/api.js
    router/index.js
    stores/app.js
    layouts/
      PublicLayout.vue
      AdminLayout.vue
    views/
      public/HomeView.vue
      admin/DashboardView.vue
      NotFoundView.vue
  views/app.blade.php
routes/
  api.php
  web.php
```
