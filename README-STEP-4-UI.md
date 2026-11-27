# Step 4 — UI update (Services redesign, frontend validation, toasts)

Patch on top of `software-firm-laravel13-step-04`. Extract into the project root and merge.

## What changed
- **Services page** redesigned to match the Roles & Permissions page: breadcrumb, large title,
  4 stat cards (total / visible / hidden / featured), directory panel with labelled filters
  (auto-applied, debounced), Reset, Refresh, Export CSV, sortable columns, "Showing x–y of z" footer.
- **No HTML `required` / `maxlength`**: forms use `novalidate` and validate in JavaScript
  (`lib/validation.js`, `lib/validators/serviceValidator.js`, `settingsValidator.js`).
  Errors appear under each field, the first invalid field is focused, and typing clears its error.
  Server 422 errors are still mapped onto the same fields.
- **Toasts** (`lib/toast.js` + `components/common/ToastContainer.vue`): shown after create, update,
  delete, visibility change, export and settings save, and for validation / server errors.
  It is dependency-free and self-mounting (no layout edits). Use anywhere:
  `import { toast } from '@/lib/toast'; toast.success('Saved')`.
- **Site settings** page uses the same look, validation and toasts.

## Backend additions (needed by the new UI)
- `GET /api/v1/services/summary` (stat cards) — `services.view`
- `GET /api/v1/services` now also accepts `featured=yes|no`, `sort` (whitelisted) and `direction`.
- Files: `routes/api.php`, `ServiceController`, `ServiceCatalog`, `ServiceRepositoryInterface`, `ServiceRepository`.

## Install
1. Merge the files (same-name files: `routes/api.php`, `cmsApi.js`, the two views, `step-4.css`).
2. `step-4.css` replaces the previous one — it is already imported in `app.css`.
3. `php artisan optimize:clear && php artisan route:list --path=api/v1/services`
4. `npm run dev`

## Notes
- Up/down ordering is enabled only when filters are cleared and the table is sorted by Order ↑
  (otherwise "neighbour" would be ambiguous).
- If you prefer the `vue-toastification` / `vue3-toastify` package, rewrite only `lib/toast.js`;
  every call site stays the same.


## Exact Nexora Step 2 visual sizing update

This revision changes the actual Step 4 page sizing, not only its font-family.
The Services and Site Settings pages now use a compact admin scale matching the
provided Roles & Permissions reference:
- Manrope 28px page headings; DM Sans 13px supporting text.
- 94px statistic cards with 48px icon tiles.
- 17px panel headings and compact panel spacing.
- 42px form controls with 8px corners.
- 10px table headings, 12px table body text and tighter row padding.
- Compact 40px buttons, 40px list tiles, tabs and drawer fields.
- Neutral light-gray borders and white surfaces, with the reference blue accent.

All overrides are scoped to `.sv-page`, so Step 2's sidebar, topbar, Roles &
Permissions page, login page and existing shared layout styles are not changed.
The two Google font families are loaded in this stylesheet: Manrope and DM Sans.
