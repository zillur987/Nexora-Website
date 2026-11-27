# Public frontend dynamic CMS integration — Laravel 13 + Vue

This is an additive frontend patch. It connects the public Vue frontend to the public CMS endpoints already declared by the Step 4 backend:

- `GET /api/v1/site/settings`
- `GET /api/v1/site/services`
- `GET /api/v1/site/services/{slug}`

It reuses the Step 2 shared Axios client at `resources/js/lib/api.js`. Do not replace that file.

## 1. Copy files

Merge the contents of this package into the Laravel project root. It adds:

- `resources/js/lib/publicCms.js`
- `resources/js/composables/useSiteCms.js`
- `resources/js/components/public/*`
- `resources/js/views/public/ServicesIndexView.vue`
- `resources/js/views/public/ServiceDetailView.vue`
- `resources/css/public-cms.css`

## 2. Import the CSS

In `resources/css/app.css`, add this import alongside your other imports:

```css
@import './public-cms.css';
```

Keep imports before ordinary CSS rules.

## 3. Add public routes

In the existing `resources/js/router/index.js`, keep all existing routes and add these two child routes inside the existing `/` route's `children` array:

```js
{
  path: 'services',
  name: 'services.index',
  component: () => import('../views/public/ServicesIndexView.vue'),
},
{
  path: 'services/:slug',
  name: 'services.show',
  component: () => import('../views/public/ServiceDetailView.vue'),
},
```

Do not replace the entire router; preserve your existing admin/auth routes.

## 4. Put dynamic services on the homepage

In your existing `resources/js/views/public/HomeView.vue`, import:

```js
import ServicesSection from '../../components/public/ServicesSection.vue'
```

Then place this where the homepage services section should appear:

```vue
<ServicesSection :limit="6" />
```

Remove or replace the old hardcoded services array/cards so content comes from the API.

## 5. Make header and footer settings dynamic

In your existing public header, replace the hardcoded company name with:

```vue
<SiteBrand />
```

and import:

```js
import SiteBrand from '../../components/public/SiteBrand.vue'
```

In your existing footer, use:

```vue
<p>{{ settings?.general?.footer_text }}</p>
<SiteContactDetails />
```

Import `SiteContactDetails` and use `useSiteCms()` in the footer script:

```js
import { onMounted } from 'vue'
import { useSiteCms } from '../composables/useSiteCms'
import SiteContactDetails from '../components/public/SiteContactDetails.vue'

const { settings, loadSettings } = useSiteCms()
onMounted(() => { if (!settings.value) loadSettings().catch(() => {}) })
```

Adjust relative import paths if your header/footer are in a different folder.

## 6. Dynamic SEO

Place `<SiteSeo />` once in your public layout, inside the template. It reads the global SEO defaults from the settings endpoint. A page can override defaults:

```vue
<SiteSeo title="About us" description="Learn about our company." />
```

For a service detail page, the included view already uses service-specific SEO fields.

## 7. Backend response contract

The frontend expects:

### Settings endpoint

```json
{
  "data": {
    "general": {
      "site_name": "Company name",
      "tagline": "Company tagline",
      "footer_text": "Footer text"
    },
    "contact": {
      "email": "hello@example.com",
      "phone": "+880...",
      "whatsapp": "+880...",
      "address": "Office address"
    },
    "social": {
      "linkedin": "https://...",
      "facebook": "https://...",
      "github": "https://...",
      "x": "https://...",
      "instagram": "https://...",
      "youtube": "https://..."
    },
    "seo": {
      "meta_title": "Default title",
      "meta_description": "Default description"
    }
  }
}
```

### Services endpoint

An array (or Laravel paginator with a `data` array), with each service containing:
`id`, `title`, `slug`, `eyebrow`, `short_description`, `description`, `features`,
`icon`, `image_url`, `meta_title`, `meta_description`.

The API must return only active/published services on public endpoints. The service detail endpoint must resolve by slug and return 404 for inactive or missing services.

## 8. Test

```powershell
php artisan route:list --path=api/v1/site
npm run build
```

Start Laravel and Vite, then visit:

- `/services`
- `/services/{a-published-service-slug}`

Also verify the homepage, header and footer after adding the component snippets.

## Important integration notes

- This package does not replace the existing Step 2 auth/router/admin files.
- It does not modify backend PHP because your Step 4 backend is reported as installed and working.
- If the existing public API returns a different JSON shape, adjust only `resources/js/lib/publicCms.js` to normalize that response; do not add duplicate backend routes.
- The included detail page renders `description` as plain text to avoid injecting unsanitized HTML. If your backend intentionally stores sanitized rich HTML, add a trusted sanitizer/renderer before rendering it as HTML.
