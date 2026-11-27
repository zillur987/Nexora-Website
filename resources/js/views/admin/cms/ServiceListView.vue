<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { servicesApi } from '../../../lib/cmsApi'
import { useAuthStore } from '../../../stores/auth'
import { toast } from '../../../lib/toast'
import { mapServerErrors, validateImage, validateService } from '../../../lib/validators/serviceValidator'

const auth = useAuthStore()
const PER_PAGE = 10
const defaultFilters = () => ({ search: '', status: '', featured: '', sort: 'sort_order', direction: 'asc' })

/* ---------- list state ---------- */
const services = ref([])
const pagination = ref({ current_page: 1, last_page: 1, total: 0, from: 0, to: 0 })
const summary = ref({ total: 0, active: 0, inactive: 0, featured: 0 })
const filters = reactive(defaultFilters())
const loading = ref(false)
const exporting = ref(false)
const error = ref('')

const hasFilters = computed(() => !!(filters.search || filters.status || filters.featured))
const canReorder = computed(() => auth.can('services.edit') && !hasFilters.value && filters.sort === 'sort_order' && filters.direction === 'asc')
const query = () => Object.fromEntries(Object.entries(filters).filter(([, value]) => value !== ''))

async function load(page = 1) {
  loading.value = true; error.value = ''
  try {
    const data = await servicesApi.list({ ...query(), page, per_page: PER_PAGE })
    services.value = data.data
    pagination.value = data
  } catch (e) { error.value = e.response?.data?.message || 'Unable to load services.' }
  finally { loading.value = false }
}
async function loadSummary() {
  try { summary.value = await servicesApi.summary() } catch { /* stat cards are non-critical */ }
}
const refresh = (page = pagination.value.current_page || 1) => Promise.all([load(page), loadSummary()])

let debounce
watch(() => [filters.search, filters.status, filters.featured], () => {
  clearTimeout(debounce)
  debounce = setTimeout(() => load(1), 300)
})
onBeforeUnmount(() => clearTimeout(debounce))

function resetFilters() { Object.assign(filters, defaultFilters()); if (!hasFilters.value) load(1) }
function sortBy(column) {
  if (filters.sort === column) filters.direction = filters.direction === 'asc' ? 'desc' : 'asc'
  else Object.assign(filters, { sort: column, direction: 'asc' })
  load(1)
}
const sortIcon = column => (filters.sort !== column ? '↕' : filters.direction === 'asc' ? '↑' : '↓')

/* ---------- row actions ---------- */
async function toggle(service) {
  try {
    Object.assign(service, await servicesApi.toggle(service.id))
    toast.success(`“${service.title}” is now ${service.is_active ? 'visible' : 'hidden'}.`, 'Visibility updated')
    loadSummary()
  } catch (e) { toast.error(e.response?.data?.message || 'Unable to update visibility.') }
}
async function move(service, direction) {
  try { await servicesApi.move(service.id, direction); await load(pagination.value.current_page) }
  catch (e) { toast.error(e.response?.data?.message || 'Unable to change order.') }
}
async function remove(service) {
  if (!window.confirm(`Delete service "${service.title}"?`)) return
  try {
    await servicesApi.remove(service.id)
    toast.success(`“${service.title}” was deleted.`, 'Service deleted')
    await refresh(services.value.length === 1 ? Math.max(pagination.value.current_page - 1, 1) : pagination.value.current_page)
  } catch (e) { toast.error(e.response?.data?.message || 'Unable to delete service.') }
}
const isFirst = index => pagination.value.current_page === 1 && index === 0
const isLast = index => pagination.value.current_page === pagination.value.last_page && index === services.value.length - 1

/* ---------- CSV export (all pages of the current filter) ---------- */
const csvCell = value => `"${String(value ?? '').replace(/"/g, '""')}"`
async function exportCsv() {
  exporting.value = true
  try {
    const rows = []
    for (let page = 1, last = 1; page <= last; page++) {
      const data = await servicesApi.list({ ...query(), page, per_page: 100 })
      rows.push(...data.data); last = data.last_page
    }
    const head = ['ID', 'Title', 'Slug', 'Eyebrow', 'Short description', 'Status', 'Featured', 'Order', 'Features', 'Updated']
    const body = rows.map(s => [s.id, s.title, s.slug, s.eyebrow, s.short_description, s.is_active ? 'Visible' : 'Hidden', s.is_featured ? 'Yes' : 'No', s.sort_order, (s.features || []).join(' | '), s.updated_at])
    const csv = [head, ...body].map(row => row.map(csvCell).join(',')).join('\r\n')
    const link = document.createElement('a')
    link.href = URL.createObjectURL(new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8' }))
    link.download = `services-${new Date().toISOString().slice(0, 10)}.csv`
    link.click(); URL.revokeObjectURL(link.href)
    toast.success(`${rows.length} services exported.`, 'Export ready')
  } catch { toast.error('Unable to export services.') }
  finally { exporting.value = false }
}

/* ---------- drawer form ---------- */
const showForm = ref(false)
const editingId = ref(null)
const saving = ref(false)
const form = ref(emptyForm())
const formErrors = ref({})
const imageFile = ref(null)
const imagePreview = ref(null)
const formEl = ref(null)

function emptyForm() {
  return { title: '', slug: '', eyebrow: '', short_description: '', description: '', icon: '', featuresText: '', meta_title: '', meta_description: '', is_active: true, is_featured: false }
}
const drawerTitle = computed(() => (editingId.value ? 'Edit service' : 'Create service'))
const clear = field => { if (formErrors.value[field]) { const { [field]: _removed, ...rest } = formErrors.value; formErrors.value = rest } }

function openCreate() {
  editingId.value = null; form.value = emptyForm(); formErrors.value = {}
  imageFile.value = null; imagePreview.value = null; showForm.value = true
}
function openEdit(service) {
  editingId.value = service.id
  form.value = {
    title: service.title, slug: service.slug, eyebrow: service.eyebrow || '', short_description: service.short_description,
    description: service.description || '', icon: service.icon || '', featuresText: (service.features || []).join('\n'),
    meta_title: service.meta_title || '', meta_description: service.meta_description || '',
    is_active: service.is_active, is_featured: service.is_featured,
  }
  formErrors.value = {}; imageFile.value = null; imagePreview.value = service.image_url; showForm.value = true
}
function onFile(event) {
  const file = event.target.files?.[0]
  clear('image')
  if (!file) return
  const message = validateImage(file)
  if (message) { formErrors.value = { ...formErrors.value, image: message }; event.target.value = ''; return }
  imageFile.value = file
  imagePreview.value = URL.createObjectURL(file)
}
async function focusFirstError() {
  await nextTick()
  formEl.value?.querySelector('.has-error input, .has-error textarea')?.focus()
}

async function save() {
  const errors = validateService(form.value)
  if (formErrors.value.image) errors.image = formErrors.value.image
  if (Object.keys(errors).length) {
    formErrors.value = errors
    toast.warning('Please correct the highlighted fields.', 'Validation')
    return focusFirstError()
  }

  saving.value = true
  const { featuresText, ...rest } = form.value
  const payload = {
    ...rest,
    features: featuresText.split('\n').map(line => line.trim()).filter(Boolean),
    ...(imageFile.value ? { image: imageFile.value } : {}),
  }
  const wasEditing = !!editingId.value
  try {
    const { data } = wasEditing ? await servicesApi.update(editingId.value, payload) : await servicesApi.create(payload)
    showForm.value = false
    toast.success(data.message || (wasEditing ? 'Service updated successfully.' : 'Service created successfully.'), wasEditing ? 'Service updated' : 'Service created')
    await refresh(wasEditing ? pagination.value.current_page : 1)
  } catch (e) {
    if (e.response?.status === 422) {
      formErrors.value = mapServerErrors(e.response.data.errors)
      toast.error(e.response.data.message || 'The given data was invalid.', 'Validation failed')
      focusFirstError()
    } else toast.error(e.response?.data?.message || 'Unable to save service.')
  } finally { saving.value = false }
}

const fmtDate = value => (value ? new Date(value).toLocaleDateString(undefined, { day: '2-digit', month: 'short', year: 'numeric' }) : '—')
onMounted(refresh)
</script>

<template>
  <section class="sv-page">
    <!-- heading -->
    <header class="sv-head">
      <div>
        <nav class="sv-crumbs">Administration <span>/</span> Website Content</nav>
        <h1>Services</h1>
        <p>Control the services shown on the public website, their order and visibility.</p>
      </div>
      <button v-if="auth.can('services.create')" class="sv-btn sv-btn--primary sv-btn--lg" @click="openCreate">＋ Add service</button>
    </header>

    <div v-if="error" class="sv-alert">{{ error }}</div>

    <!-- stat cards -->
    <div class="sv-stats">
      <article class="sv-stat"><span class="sv-stat__icon is-blue">◈</span><div><small>Total services</small><strong>{{ summary.total }}</strong></div></article>
      <article class="sv-stat"><span class="sv-stat__icon is-green">◉</span><div><small>Visible on website</small><strong>{{ summary.active }}</strong></div></article>
      <article class="sv-stat"><span class="sv-stat__icon is-purple">◌</span><div><small>Hidden services</small><strong>{{ summary.inactive }}</strong></div></article>
      <article class="sv-stat"><span class="sv-stat__icon is-orange">★</span><div><small>Featured services</small><strong>{{ summary.featured }}</strong></div></article>
    </div>

    <!-- panel -->
    <section class="sv-panel">
      <div class="sv-panel__head">
        <div><h2>Website services</h2><p>Manage what visitors see in the services section.</p></div>
        <div class="sv-panel__tools">
          <button class="sv-btn sv-btn--light" :disabled="exporting" @click="exportCsv">⇩ {{ exporting ? 'Exporting…' : 'Export CSV' }}</button>
          <button class="sv-btn sv-btn--light" :disabled="loading" @click="refresh()">↻ Refresh</button>
        </div>
      </div>

      <div class="sv-filters">
        <label class="sv-filter sv-filter--grow">Search services<input v-model="filters.search" class="sv-input" placeholder="Search title, slug or description…" type="search"></label>
        <label class="sv-filter">Status<select v-model="filters.status" class="sv-input"><option value="">All statuses</option><option value="active">Visible</option><option value="inactive">Hidden</option></select></label>
        <label class="sv-filter">Featured<select v-model="filters.featured" class="sv-input"><option value="">All services</option><option value="yes">Featured only</option><option value="no">Not featured</option></select></label>
        <button class="sv-btn sv-btn--light sv-btn--lg" :disabled="!hasFilters && filters.sort === 'sort_order' && filters.direction === 'asc'" @click="resetFilters">Reset</button>
      </div>

      <div class="sv-directory">
        <div><strong>Service directory</strong><small>{{ pagination.total }} matching services</small></div>
        <small>{{ summary.total }} total records</small>
      </div>

      <div class="sv-table-wrap">
        <table class="sv-table">
          <thead>
            <tr>
              <th><button class="sv-sort" @click="sortBy('title')">Service {{ sortIcon('title') }}</button></th>
              <th class="sv-center">Features</th>
              <th class="sv-center"><button class="sv-sort" @click="sortBy('sort_order')">Order {{ sortIcon('sort_order') }}</button></th>
              <th><button class="sv-sort" @click="sortBy('is_active')">Status {{ sortIcon('is_active') }}</button></th>
              <th><button class="sv-sort" @click="sortBy('updated_at')">Updated {{ sortIcon('updated_at') }}</button></th>
              <th class="sv-right">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(service, index) in services" :key="service.id">
              <td>
                <div class="sv-cell">
                  <img v-if="service.image_url" :src="service.image_url" alt="" class="sv-tile sv-tile--img">
                  <span v-else class="sv-tile">{{ service.title.slice(0, 1).toUpperCase() }}</span>
                  <div class="sv-cell__text">
                    <strong>{{ service.title }}<em v-if="service.is_featured" class="sv-featured">★ Featured</em></strong>
                    <small>{{ service.short_description }}</small>
                  </div>
                </div>
              </td>
              <td class="sv-center"><span class="sv-count">{{ (service.features || []).length }}</span> <span class="sv-muted">features</span></td>
              <td class="sv-center">
                <div class="sv-order">
                  <button :disabled="!canReorder || isFirst(index)" aria-label="Move up" @click="move(service, 'up')">↑</button>
                  <span>{{ service.sort_order }}</span>
                  <button :disabled="!canReorder || isLast(index)" aria-label="Move down" @click="move(service, 'down')">↓</button>
                </div>
              </td>
              <td><button class="sv-plain" :disabled="!auth.can('services.edit')" :title="auth.can('services.edit') ? 'Click to change visibility' : ''" @click="toggle(service)"><span :class="['sv-pill', service.is_active ? 'is-on' : 'is-off']">{{ service.is_active ? 'Visible' : 'Hidden' }}</span></button></td>
              <td class="sv-muted">{{ fmtDate(service.updated_at) }}</td>
              <td class="sv-right"><div class="sv-actions"><button v-if="auth.can('services.edit')" class="sv-link" @click="openEdit(service)">Edit</button><button v-if="auth.can('services.delete')" class="sv-link sv-link--danger" @click="remove(service)">Delete</button></div></td>
            </tr>
            <tr v-if="loading"><td colspan="6" class="sv-empty">Loading services…</td></tr>
            <tr v-else-if="!services.length"><td colspan="6" class="sv-empty">{{ hasFilters ? 'No services match your filters.' : 'No services yet. Click “Add service” to create the first one.' }}</td></tr>
          </tbody>
        </table>
      </div>

      <footer class="sv-foot">
        <span>Showing {{ pagination.from || 0 }}–{{ pagination.to || 0 }} of {{ pagination.total }} services<template v-if="!canReorder && auth.can('services.edit')"> · reordering is available when filters are cleared and sorted by order</template></span>
        <div v-if="pagination.last_page > 1" class="sv-pager">
          <button class="sv-btn sv-btn--light" :disabled="pagination.current_page <= 1" @click="load(pagination.current_page - 1)">Previous</button>
          <span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span>
          <button class="sv-btn sv-btn--light" :disabled="pagination.current_page >= pagination.last_page" @click="load(pagination.current_page + 1)">Next</button>
        </div>
      </footer>
    </section>

    <!-- drawer -->
    <div v-if="showForm" class="sv-backdrop" @click.self="showForm = false">
      <aside class="sv-drawer" role="dialog" aria-modal="true" :aria-label="drawerTitle">
        <header class="sv-drawer__head">
          <div><small>SERVICE DETAILS</small><h2>{{ drawerTitle }}</h2></div>
          <button class="sv-close" type="button" aria-label="Close" @click="showForm = false">×</button>
        </header>

        <form ref="formEl" class="sv-form" novalidate @submit.prevent="save">
          <div class="sv-form__body">
            <label :class="['sv-field', { 'has-error': formErrors.title }]">
              <span>Title <i>*</i></span>
              <input v-model="form.title" class="sv-input" placeholder="e.g. Web development" @input="clear('title')">
              <small v-if="formErrors.title" class="sv-error">{{ formErrors.title }}</small>
            </label>

            <div class="sv-grid-2">
              <label :class="['sv-field', { 'has-error': formErrors.eyebrow }]">
                <span>Eyebrow</span>
                <input v-model="form.eyebrow" class="sv-input" placeholder="e.g. Web experiences" @input="clear('eyebrow')">
                <small v-if="formErrors.eyebrow" class="sv-error">{{ formErrors.eyebrow }}</small>
              </label>
              <label :class="['sv-field', { 'has-error': formErrors.slug }]">
                <span>Slug</span>
                <input v-model="form.slug" class="sv-input" placeholder="Generated from the title" @input="clear('slug')">
                <small v-if="formErrors.slug" class="sv-error">{{ formErrors.slug }}</small>
              </label>
            </div>

            <label :class="['sv-field', { 'has-error': formErrors.short_description }]">
              <span>Short description <i>*</i><b>{{ form.short_description.length }}/255</b></span>
              <textarea v-model="form.short_description" class="sv-input" rows="2" placeholder="One or two sentences shown on the service card" @input="clear('short_description')"></textarea>
              <small v-if="formErrors.short_description" class="sv-error">{{ formErrors.short_description }}</small>
            </label>

            <label :class="['sv-field', { 'has-error': formErrors.description }]">
              <span>Full description</span>
              <textarea v-model="form.description" class="sv-input" rows="5" @input="clear('description')"></textarea>
              <small v-if="formErrors.description" class="sv-error">{{ formErrors.description }}</small>
              <small v-else class="sv-hint">Separate paragraphs with a blank line.</small>
            </label>

            <label :class="['sv-field', { 'has-error': formErrors.featuresText }]">
              <span>Key features</span>
              <textarea v-model="form.featuresText" class="sv-input" rows="4" placeholder="One feature per line" @input="clear('featuresText')"></textarea>
              <small v-if="formErrors.featuresText" class="sv-error">{{ formErrors.featuresText }}</small>
              <small v-else class="sv-hint">One feature per line, up to 12.</small>
            </label>

            <div class="sv-grid-2">
              <label :class="['sv-field', { 'has-error': formErrors.icon }]">
                <span>Icon key</span>
                <input v-model="form.icon" class="sv-input" placeholder="e.g. code, cloud" @input="clear('icon')">
                <small v-if="formErrors.icon" class="sv-error">{{ formErrors.icon }}</small>
              </label>
              <label :class="['sv-field', { 'has-error': formErrors.image }]">
                <span>Image</span>
                <input type="file" class="sv-input sv-file" accept="image/png,image/jpeg,image/webp" @change="onFile">
                <small v-if="formErrors.image" class="sv-error">{{ formErrors.image }}</small>
                <small v-else class="sv-hint">JPG, PNG or WebP, up to 2 MB.</small>
              </label>
            </div>
            <img v-if="imagePreview" :src="imagePreview" alt="" class="sv-preview">

            <div class="sv-grid-2">
              <label :class="['sv-field', { 'has-error': formErrors.meta_title }]">
                <span>Meta title</span>
                <input v-model="form.meta_title" class="sv-input" @input="clear('meta_title')">
                <small v-if="formErrors.meta_title" class="sv-error">{{ formErrors.meta_title }}</small>
              </label>
              <label :class="['sv-field', { 'has-error': formErrors.meta_description }]">
                <span>Meta description</span>
                <input v-model="form.meta_description" class="sv-input" @input="clear('meta_description')">
                <small v-if="formErrors.meta_description" class="sv-error">{{ formErrors.meta_description }}</small>
              </label>
            </div>

            <label class="sv-check"><input v-model="form.is_active" type="checkbox"> Visible on the website</label>
            <label class="sv-check"><input v-model="form.is_featured" type="checkbox"> Featured service</label>
          </div>

          <footer class="sv-drawer__foot">
            <button type="button" class="sv-btn sv-btn--light" @click="showForm = false">Cancel</button>
            <button class="sv-btn sv-btn--primary" :disabled="saving">{{ saving ? 'Saving…' : editingId ? 'Update service' : 'Save service' }}</button>
          </footer>
        </form>
      </aside>
    </div>
  </section>
</template>
