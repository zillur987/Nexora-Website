
<script setup>
import { computed, onMounted, ref } from 'vue'
import { toast } from 'vue3-toastify'
import api from '../../../lib/api'

const roles = ref([])
const permissions = ref([])

const loading = ref(false)
const saving = ref(false)
const error = ref('')
const showForm = ref(false)
const editingId = ref(null)

const search = ref('')
const typeFilter = ref('')
const permissionFilter = ref('')
const sortBy = ref('name')
const sortDirection = ref('asc')

const form = ref(emptyForm())
const formErrors = ref({})

function emptyForm() {
  return {
    name: '',
    description: '',
    permissions: [],
  }
}

const title = computed(() =>
  editingId.value ? 'Edit role' : 'Create role'
)

const groupedPermissions = computed(() => {
  return permissions.value.reduce((groups, permission) => {
    const group = permission.group || 'General'

    if (!groups[group]) groups[group] = []

    groups[group].push(permission)

    return groups
  }, {})
})

const filteredRoles = computed(() => {
  let result = [...roles.value]

  const term = search.value.trim().toLowerCase()

  if (term) {
    result = result.filter(role =>
      role.name?.toLowerCase().includes(term) ||
      role.slug?.toLowerCase().includes(term) ||
      role.description?.toLowerCase().includes(term)
    )
  }

  if (typeFilter.value) {
    result = result.filter(role =>
      typeFilter.value === 'system'
        ? role.is_system
        : !role.is_system
    )
  }

  if (permissionFilter.value === 'assigned') {
    result = result.filter(role => (role.permissions || []).length > 0)
  }

  if (permissionFilter.value === 'none') {
    result = result.filter(role => !(role.permissions || []).length)
  }

  result.sort((a, b) => {
    let first
    let second

    if (sortBy.value === 'permissions') {
      first = (a.permissions || []).length
      second = (b.permissions || []).length
    } else if (sortBy.value === 'users_count') {
      first = Number(a.users_count || 0)
      second = Number(b.users_count || 0)
    } else if (sortBy.value === 'type') {
      first = a.is_system ? 1 : 0
      second = b.is_system ? 1 : 0
    } else {
      first = String(a[sortBy.value] || '').toLowerCase()
      second = String(b[sortBy.value] || '').toLowerCase()
    }

    const comparison = first < second ? -1 : first > second ? 1 : 0

    return sortDirection.value === 'asc'
      ? comparison
      : -comparison
  })

  return result
})

const totalSystemRoles = computed(() =>
  roles.value.filter(role => role.is_system).length
)

const totalCustomRoles = computed(() =>
  roles.value.filter(role => !role.is_system).length
)

const totalAssignedPermissions = computed(() =>
  roles.value.reduce(
    (total, role) => total + (role.permissions || []).length,
    0
  )
)

// --------------------------------------------------
// LOAD DATA
// --------------------------------------------------

async function loadRoles() {
  loading.value = true
  error.value = ''

  try {
    const [roleResponse, permissionResponse] = await Promise.all([
      api.get('/roles'),
      api.get('/permissions'),
    ])

    roles.value = roleResponse.data.data || []
    permissions.value = permissionResponse.data.data || []
  } catch (e) {
    error.value =
      e.response?.data?.message ||
      'Unable to load roles and permissions.'

    toast.error(error.value)
  } finally {
    loading.value = false
  }
}

// --------------------------------------------------
// FILTERS
// --------------------------------------------------

function resetFilters() {
  search.value = ''
  typeFilter.value = ''
  permissionFilter.value = ''
}

function toggleSort(field) {
  if (sortBy.value === field) {
    sortDirection.value =
      sortDirection.value === 'asc' ? 'desc' : 'asc'
  } else {
    sortBy.value = field
    sortDirection.value = 'asc'
  }
}

function sortIcon(field) {
  if (sortBy.value !== field) return '↕'

  return sortDirection.value === 'asc' ? '↑' : '↓'
}

// --------------------------------------------------
// FORM VALIDATION
// --------------------------------------------------

function validateForm() {
  const errors = {}
  const name = form.value.name.trim()

  if (!name) {
    errors.name = ['Role name is required.']
  } else if (name.length < 2) {
    errors.name = ['Role name must be at least 2 characters.']
  } else if (name.length > 100) {
    errors.name = ['Role name cannot exceed 100 characters.']
  }

  if (form.value.description.length > 500) {
    errors.description = ['Description cannot exceed 500 characters.']
  }

  formErrors.value = errors

  return Object.keys(errors).length === 0
}

function clearFieldError(field) {
  if (!formErrors.value[field]) return

  const updated = { ...formErrors.value }
  delete updated[field]
  formErrors.value = updated
}

// --------------------------------------------------
// PERMISSION SELECTION
// --------------------------------------------------

function isGroupSelected(items) {
  return items.length > 0 &&
    items.every(permission =>
      form.value.permissions.includes(permission.id)
    )
}

function togglePermissionGroup(items) {
  const ids = items.map(permission => permission.id)

  if (isGroupSelected(items)) {
    form.value.permissions = form.value.permissions.filter(
      id => !ids.includes(id)
    )
  } else {
    form.value.permissions = [
      ...new Set([...form.value.permissions, ...ids]),
    ]
  }
}

function selectAllPermissions() {
  form.value.permissions = permissions.value.map(
    permission => permission.id
  )
}

function clearPermissions() {
  form.value.permissions = []
}

// --------------------------------------------------
// CREATE / EDIT
// --------------------------------------------------

function openCreate() {
  editingId.value = null
  form.value = emptyForm()
  formErrors.value = {}
  error.value = ''
  showForm.value = true
}

function openEdit(role) {
  if (role.is_system) {
    toast.warning('System roles cannot be modified.')
    return
  }

  editingId.value = role.id

  form.value = {
    name: role.name || '',
    description: role.description || '',
    permissions: (role.permissions || []).map(permission => permission.id),
  }

  formErrors.value = {}
  error.value = ''
  showForm.value = true
}

// --------------------------------------------------
// LOCAL TABLE UPDATE
// --------------------------------------------------

function addRoleLocally(role) {
  roles.value.unshift({
    ...role,
    users_count: role.users_count ?? 0,
    is_system: false,
  })
}

function updateRoleLocally(updatedRole) {
  const index = roles.value.findIndex(
    role => role.id === updatedRole.id
  )

  if (index === -1) return

  roles.value[index] = {
    ...roles.value[index],
    ...updatedRole,
    users_count: roles.value[index].users_count ?? 0,
    is_system: false,
  }
}

// --------------------------------------------------
// SAVE ROLE
// --------------------------------------------------

async function saveRole() {
  formErrors.value = {}
  error.value = ''

  if (!validateForm()) {
    toast.warning('Please correct the highlighted fields.')
    return
  }

  saving.value = true

  try {
    const payload = {
      name: form.value.name.trim(),
      description: form.value.description.trim(),
      permissions: form.value.permissions,
    }

    if (editingId.value) {
      const { data } = await api.put(
        `/roles/${editingId.value}`,
        payload
      )

      updateRoleLocally(data.data)

      toast.success('Role updated successfully.')
    } else {
      const { data } = await api.post('/roles', payload)

      addRoleLocally(data.data)

      toast.success('Role created successfully.')
    }

    showForm.value = false
    form.value = emptyForm()
    formErrors.value = {}

  } catch (e) {
    if (e.response?.status === 422) {
      formErrors.value = e.response.data.errors || {}

      toast.error(
        e.response.data.message || 'Please check the role information.'
      )
    } else {
      const message =
        e.response?.data?.message || 'Unable to save role.'

      error.value = message
      toast.error(message)
    }
  } finally {
    saving.value = false
  }
}

// --------------------------------------------------
// DELETE ROLE
// --------------------------------------------------

async function deleteRole(role) {
  if (role.is_system) {
    toast.warning('System roles cannot be deleted.')
    return
  }

  const confirmed = window.confirm(
    `Delete role "${role.name}"? Users assigned to this role will lose this role assignment.`
  )

  if (!confirmed) return

  try {
    await api.delete(`/roles/${role.id}`)

    roles.value = roles.value.filter(
      item => item.id !== role.id
    )

    toast.success('Role deleted successfully.')
  } catch (e) {
    toast.error(
      e.response?.data?.message || 'Unable to delete role.'
    )
  }
}

// --------------------------------------------------
// CSV EXPORT
// --------------------------------------------------

function exportCSV() {
  if (!filteredRoles.value.length) {
    toast.warning('No roles available to export.')
    return
  }

  const headers = [
    'ID',
    'Role Name',
    'Slug',
    'Description',
    'Type',
    'Users',
    'Permission Count',
    'Permissions',
  ]

  const rows = filteredRoles.value.map(role => [
    role.id,
    role.name,
    role.slug,
    role.description || '',
    role.is_system ? 'System' : 'Custom',
    role.users_count || 0,
    (role.permissions || []).length,
    (role.permissions || [])
      .map(permission => permission.name)
      .join('; '),
  ])

  const escapeCSV = value =>
    `"${String(value ?? '').replace(/"/g, '""')}"`

  const csv = [headers, ...rows]
    .map(row => row.map(escapeCSV).join(','))
    .join('\r\n')

  const blob = new Blob(
    ['\uFEFF' + csv],
    { type: 'text/csv;charset=utf-8;' }
  )

  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')

  link.href = url
  link.download = `roles-${new Date().toISOString().slice(0, 10)}.csv`

  document.body.appendChild(link)
  link.click()
  link.remove()

  URL.revokeObjectURL(url)

  toast.success('Roles exported successfully.')
}

onMounted(loadRoles)
</script>

<template>
  <section class="roles-page">

    <!-- HEADER -->
    <header class="roles-header">
      <div>
        <div class="roles-breadcrumb">
          Administration <span>/</span> Access Management
        </div>

        <h1>Roles & Permissions</h1>
        <p>Control workspace access through roles and permission assignments.</p>
      </div>

      <button class="role-primary-btn" @click="openCreate">
        ＋ Create role
      </button>
    </header>

    <!-- SUMMARY -->
    <div class="roles-summary">
      <article class="role-summary-card">
        <div class="role-summary-icon blue">♙</div>
        <div>
          <span>Total roles</span>
          <strong>{{ roles.length }}</strong>
        </div>
      </article>

      <article class="role-summary-card">
        <div class="role-summary-icon purple">◆</div>
        <div>
          <span>System roles</span>
          <strong>{{ totalSystemRoles }}</strong>
        </div>
      </article>

      <article class="role-summary-card">
        <div class="role-summary-icon green">◇</div>
        <div>
          <span>Custom roles</span>
          <strong>{{ totalCustomRoles }}</strong>
        </div>
      </article>

      <article class="role-summary-card">
        <div class="role-summary-icon orange">✓</div>
        <div>
          <span>Assigned permissions</span>
          <strong>{{ totalAssignedPermissions }}</strong>
        </div>
      </article>
    </div>

    <div v-if="error" class="roles-error">
      {{ error }}
    </div>

    <!-- MAIN PANEL -->
    <section class="roles-panel">

      <div class="roles-panel-header">
        <div>
          <h2>Workspace roles</h2>
          <p>Manage roles and their access permissions.</p>
        </div>

        <div class="roles-header-actions">
          <button class="role-outline-btn" @click="exportCSV">
            ⇩ Export CSV
          </button>

          <button
            class="role-outline-btn"
            :disabled="loading"
            @click="loadRoles"
          >
            ↻ Refresh
          </button>
        </div>
      </div>

      <!-- FILTERS -->
      <div class="roles-filters">

        <div class="role-filter-field role-search-field">
          <label>Search roles</label>
          <input
            v-model="search"
            type="search"
            placeholder="Search role name, slug or description..."
          >
        </div>

        <div class="role-filter-field">
          <label>Role type</label>
          <select v-model="typeFilter">
            <option value="">All types</option>
            <option value="system">System</option>
            <option value="custom">Custom</option>
          </select>
        </div>

        <div class="role-filter-field">
          <label>Permission assignment</label>
          <select v-model="permissionFilter">
            <option value="">All roles</option>
            <option value="assigned">With permissions</option>
            <option value="none">Without permissions</option>
          </select>
        </div>

        <button class="role-reset-btn" @click="resetFilters">
          Reset
        </button>

      </div>

      <!-- TABLE TOOLBAR -->
      <div class="roles-table-toolbar">
        <div>
          <strong>Role directory</strong>
          <span>{{ filteredRoles.length }} matching roles</span>
        </div>

        <span class="roles-total">
          {{ roles.length }} total records
        </span>
      </div>

      <!-- TABLE -->
      <div class="roles-table-wrap">
        <table class="roles-table">

          <thead>
            <tr>
              <th>
                <button @click="toggleSort('name')">
                  ROLE {{ sortIcon('name') }}
                </button>
              </th>

              <th>
                <button @click="toggleSort('permissions')">
                  PERMISSIONS {{ sortIcon('permissions') }}
                </button>
              </th>

              <th>
                <button @click="toggleSort('users_count')">
                  USERS {{ sortIcon('users_count') }}
                </button>
              </th>

              <th>
                <button @click="toggleSort('type')">
                  TYPE {{ sortIcon('type') }}
                </button>
              </th>

              <th class="role-actions-heading">ACTIONS</th>
            </tr>
          </thead>

          <tbody>
            <tr v-for="role in filteredRoles" :key="role.id">

              <td>
                <div class="role-name-cell">
                  <div class="role-avatar">
                    {{ role.name?.charAt(0).toUpperCase() }}
                  </div>

                  <div>
                    <strong>{{ role.name }}</strong>
                    <small>{{ role.description || role.slug }}</small>
                  </div>
                </div>
              </td>

              <td>
                <span class="role-count">
                  {{ (role.permissions || []).length }}
                  permissions
                </span>
              </td>

              <td>
                <span class="role-users-count">
                  {{ role.users_count || 0 }}
                </span>
                <span class="role-users-label">users</span>
              </td>

              <td>
                <span
                  :class="[
                    'role-type-badge',
                    role.is_system ? 'system' : 'custom'
                  ]"
                >
                  {{ role.is_system ? 'System' : 'Custom' }}
                </span>
              </td>

              <td>
                <div class="role-row-actions">
                  <button
                    class="role-edit-btn"
                    :disabled="role.is_system"
                    @click="openEdit(role)"
                  >
                    Edit
                  </button>

                  <button
                    class="role-delete-btn"
                    :disabled="role.is_system"
                    @click="deleteRole(role)"
                  >
                    Delete
                  </button>
                </div>
              </td>
            </tr>

            <tr v-if="loading">
              <td colspan="5" class="roles-empty">
                Loading roles...
              </td>
            </tr>

            <tr v-else-if="!filteredRoles.length">
              <td colspan="5" class="roles-empty">
                <strong>No roles found</strong>
                <span>Try changing your search or filters.</span>
              </td>
            </tr>
          </tbody>

        </table>
      </div>

      <div class="roles-table-footer">
        Showing {{ filteredRoles.length }} of {{ roles.length }} roles
      </div>

    </section>

    <!-- CREATE / EDIT DRAWER -->
    <div
      v-if="showForm"
      class="role-drawer-backdrop"
      @click.self="showForm = false"
    >
      <aside class="role-drawer">

        <header class="role-drawer-header">
          <div>
            <span>ACCESS CONFIGURATION</span>
            <h2>{{ title }}</h2>
            <p>Configure role information and permissions.</p>
          </div>

          <button
            type="button"
            class="role-drawer-close"
            @click="showForm = false"
          >
            ×
          </button>
        </header>

        <form class="role-form" @submit.prevent="saveRole" novalidate>

          <div class="role-form-section">
            <h3>Role information</h3>

            <label class="role-form-group">
              Role name

              <input
                v-model="form.name"
                type="text"
                class="role-control"
                placeholder="e.g. Sales Manager"
                maxlength="100"
                @input="clearFieldError('name')"
              >

              <small v-if="formErrors.name" class="role-form-error">
                {{ formErrors.name[0] }}
              </small>
            </label>

            <label class="role-form-group">
              Description

              <textarea
                v-model="form.description"
                class="role-control role-textarea"
                placeholder="Describe the responsibilities of this role..."
                maxlength="500"
                @input="clearFieldError('description')"
              ></textarea>

              <small v-if="formErrors.description" class="role-form-error">
                {{ formErrors.description[0] }}
              </small>
            </label>
          </div>

          <div class="role-permission-section">

            <div class="role-permission-title">
              <div>
                <h3>Permissions</h3>
                <p>Choose what users with this role can access.</p>
              </div>

              <span>
                {{ form.permissions.length }} / {{ permissions.length }}
              </span>
            </div>

            <div class="permission-global-actions">
              <button type="button" @click="selectAllPermissions">
                Select all
              </button>

              <button type="button" @click="clearPermissions">
                Clear all
              </button>
            </div>

            <div
              v-if="!permissions.length"
              class="permission-empty"
            >
              No permissions available.
            </div>

            <section
              v-for="(items, group) in groupedPermissions"
              :key="group"
              class="permission-group"
            >
              <div class="permission-group-header">
                <strong>{{ group }}</strong>

                <label>
                  <input
                    type="checkbox"
                    :checked="isGroupSelected(items)"
                    @change="togglePermissionGroup(items)"
                  >
                  Select group
                </label>
              </div>

              <label
                v-for="permission in items"
                :key="permission.id"
                class="permission-option"
              >
                <input
                  v-model="form.permissions"
                  type="checkbox"
                  :value="permission.id"
                >

                <span>
                  <strong>{{ permission.name }}</strong>
                  <small>{{ permission.slug }}</small>
                </span>
              </label>
            </section>

          </div>

          <footer class="role-drawer-footer">
            <button
              type="button"
              class="role-cancel-btn"
              :disabled="saving"
              @click="showForm = false"
            >
              Cancel
            </button>

            <button
              type="submit"
              class="role-primary-btn"
              :disabled="saving"
            >
              {{ saving ? 'Saving...' : 'Save role' }}
            </button>
          </footer>

        </form>

      </aside>
    </div>

  </section>
</template>

<style scoped>
.roles-page {
  color: #202939;
  padding-bottom: 30px;
  font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
}

.roles-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
  margin-bottom: 23px;
}

.roles-breadcrumb {
  color: #8993a3;
  font-size: 12px;
  margin-bottom: 8px;
}

.roles-breadcrumb span {
  padding: 0 7px;
}

.roles-header h1 {
  margin: 0;
  font-size: 26px;
  font-weight: 750;
  letter-spacing: -.7px;
}

.roles-header p {
  color: #8791a1;
  font-size: 12px;
  margin: 7px 0 0;
}

.role-primary-btn {
  border: 0;
  border-radius: 8px;
  background: #315efb;
  color: white;
  padding: 11px 17px;
  font-size: 12px;
  font-weight: 700;
  cursor: pointer;
  transition: .2s;
}

.role-primary-btn:hover {
  background: #244bd4;
}

.role-primary-btn:disabled {
  opacity: .6;
  cursor: not-allowed;
}

.roles-summary {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 14px;
  margin-bottom: 21px;
}

.role-summary-card {
  display: flex;
  align-items: center;
  gap: 13px;
  padding: 17px;
  background: white;
  border: 1px solid #e9edf3;
  border-radius: 10px;
}

.role-summary-icon {
  width: 42px;
  height: 42px;
  border-radius: 9px;
  display: grid;
  place-items: center;
  font-size: 19px;
  font-weight: 750;
}

.role-summary-icon.blue {
  color: #315efb;
  background: #edf2ff;
}

.role-summary-icon.purple {
  color: #8054d8;
  background: #f3edff;
}

.role-summary-icon.green {
  color: #16965c;
  background: #e9f9f0;
}

.role-summary-icon.orange {
  color: #d97736;
  background: #fff2e8;
}

.role-summary-card span {
  display: block;
  color: #8791a1;
  font-size: 11px;
  margin-bottom: 5px;
}

.role-summary-card strong {
  font-size: 22px;
  font-weight: 750;
}

.roles-panel {
  background: white;
  border: 1px solid #e8edf3;
  border-radius: 11px;
  overflow: hidden;
  box-shadow: 0 3px 12px rgba(30, 45, 75, .025);
}

.roles-panel-header {
  padding: 20px 22px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 15px;
}

.roles-panel-header h2 {
  font-size: 15px;
  margin: 0;
  font-weight: 750;
}

.roles-panel-header p {
  font-size: 11px;
  color: #8a94a3;
  margin: 5px 0 0;
}

.roles-header-actions {
  display: flex;
  gap: 8px;
}

.role-outline-btn {
  background: white;
  border: 1px solid #e1e6ee;
  border-radius: 7px;
  color: #536075;
  padding: 9px 12px;
  font-size: 11px;
  font-weight: 650;
  cursor: pointer;
}

.role-outline-btn:hover {
  background: #f8faff;
}

.roles-filters {
  display: grid;
  grid-template-columns: 1.8fr 1fr 1.2fr auto;
  align-items: end;
  gap: 12px;
  padding: 16px 22px;
  background: #f8faff;
  border-top: 1px solid #edf0f5;
  border-bottom: 1px solid #edf0f5;
}

.role-filter-field label {
  display: block;
  font-size: 10px;
  color: #667085;
  font-weight: 700;
  margin-bottom: 7px;
}

.role-filter-field input,
.role-filter-field select {
  width: 100%;
  height: 37px;
  box-sizing: border-box;
  border: 1px solid #e0e5ed;
  border-radius: 7px;
  padding: 0 10px;
  background: white;
  color: #344054;
  font-size: 11px;
  outline: none;
}

.role-filter-field input:focus,
.role-filter-field select:focus {
  border-color: #7290ff;
  box-shadow: 0 0 0 3px rgba(49, 94, 251, .08);
}

.role-reset-btn {
  height: 37px;
  border: 1px solid #e0e5ed;
  background: white;
  border-radius: 7px;
  padding: 0 13px;
  color: #667085;
  font-size: 11px;
  font-weight: 650;
  cursor: pointer;
}

.roles-table-toolbar {
  padding: 16px 22px;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.roles-table-toolbar > div {
  display: flex;
  align-items: center;
  gap: 10px;
}

.roles-table-toolbar strong {
  font-size: 12px;
}

.roles-table-toolbar span {
  color: #929baa;
  font-size: 10px;
}

.roles-total {
  color: #929baa;
  font-size: 10px;
}

.roles-table-wrap {
  overflow-x: auto;
}

.roles-table {
  width: 100%;
  min-width: 740px;
  border-collapse: collapse;
}

.roles-table thead {
  background: #f8f9fc;
}

.roles-table th {
  padding: 12px 18px;
  text-align: left;
  color: #8791a1;
  font-size: 10px;
  letter-spacing: .5px;
  font-weight: 750;
  border-top: 1px solid #edf0f5;
  border-bottom: 1px solid #edf0f5;
}

.roles-table th button {
  border: 0;
  padding: 0;
  background: transparent;
  color: inherit;
  font: inherit;
  letter-spacing: inherit;
  cursor: pointer;
}

.roles-table th button:hover {
  color: #315efb;
}

.roles-table td {
  padding: 14px 18px;
  border-bottom: 1px solid #f0f2f6;
  font-size: 11px;
  color: #536075;
  vertical-align: middle;
}

.roles-table tbody tr:hover {
  background: #fafbff;
}

.role-name-cell {
  display: flex;
  align-items: center;
  gap: 11px;
}

.role-avatar {
  width: 35px;
  height: 35px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
  border-radius: 9px;
  background: #edf2ff;
  color: #315efb;
  font-weight: 750;
  font-size: 13px;
}

.role-name-cell strong {
  display: block;
  color: #293449;
  font-size: 12px;
}

.role-name-cell small {
  display: block;
  margin-top: 4px;
  color: #929baa;
  font-size: 10px;
}

.role-count {
  color: #5269b8;
  font-weight: 700;
}

.role-users-count {
  color: #344054;
  font-weight: 750;
}

.role-users-label {
  margin-left: 4px;
  color: #929baa;
}

.role-type-badge {
  display: inline-block;
  padding: 5px 9px;
  border-radius: 20px;
  font-size: 10px;
  font-weight: 700;
}

.role-type-badge.system {
  background: #f2edff;
  color: #8054d8;
}

.role-type-badge.custom {
  background: #e9f8f0;
  color: #16844d;
}

.role-row-actions {
  display: flex;
  align-items: center;
  gap: 12px;
}

.role-edit-btn,
.role-delete-btn {
  border: 0;
  background: transparent;
  font-size: 11px;
  font-weight: 650;
  cursor: pointer;
}

.role-edit-btn {
  color: #315efb;
}

.role-delete-btn {
  color: #d45d5d;
}

.role-edit-btn:disabled,
.role-delete-btn:disabled {
  color: #c3c9d2;
  cursor: not-allowed;
}

.roles-empty {
  text-align: center;
  padding: 35px !important;
  color: #929baa !important;
}

.roles-empty strong,
.roles-empty span {
  display: block;
  margin: 5px;
}

.roles-table-footer {
  padding: 14px 22px;
  color: #929baa;
  font-size: 10px;
  border-top: 1px solid #edf0f5;
}

.roles-error {
  padding: 11px 14px;
  margin-bottom: 15px;
  border-radius: 8px;
  background: #fff1f0;
  border: 1px solid #ffdbd8;
  color: #c34440;
  font-size: 12px;
}

/* DRAWER */

.role-drawer-backdrop {
  position: fixed;
  inset: 0;
  z-index: 1000;
  display: flex;
  justify-content: flex-end;
  background: rgba(16, 24, 40, .45);
  backdrop-filter: blur(2px);
}

.role-drawer {
  width: 540px;
  max-width: 100%;
  height: 100%;
  display: flex;
  flex-direction: column;
  background: white;
  box-shadow: -10px 0 35px rgba(16, 24, 40, .12);
}

.role-drawer-header {
  flex-shrink: 0;
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  padding: 23px;
  border-bottom: 1px solid #edf0f5;
}

.role-drawer-header > div > span {
  color: #315efb;
  font-size: 10px;
  font-weight: 750;
  letter-spacing: .8px;
}

.role-drawer-header h2 {
  margin: 7px 0 5px;
  font-size: 20px;
  font-weight: 750;
}

.role-drawer-header p {
  margin: 0;
  color: #8b95a5;
  font-size: 11px;
}

.role-drawer-close {
  width: 32px;
  height: 32px;
  border: 0;
  border-radius: 7px;
  background: #f3f5f8;
  color: #586477;
  font-size: 22px;
  cursor: pointer;
}

.role-form {
  flex: 1;
  min-height: 0;
  overflow-y: auto;
  padding: 22px;
}

.role-form-section h3,
.role-permission-title h3 {
  color: #354158;
  font-size: 12px;
  margin: 0 0 15px;
  font-weight: 750;
}

.role-form-group {
  display: block;
  margin-bottom: 16px;
  color: #485469;
  font-size: 11px;
  font-weight: 650;
}

.role-control {
  display: block;
  width: 100%;
  box-sizing: border-box;
  height: 40px;
  margin-top: 7px;
  padding: 0 11px;
  border: 1px solid #e0e5ed;
  border-radius: 7px;
  outline: none;
  background: white;
  color: #344054;
  font-size: 12px;
}

.role-control:focus {
  border-color: #7290ff;
  box-shadow: 0 0 0 3px rgba(49, 94, 251, .08);
}

.role-textarea {
  height: 85px;
  padding: 10px;
  resize: vertical;
}

.role-form-error {
  display: block;
  margin-top: 5px;
  color: #dc4c4c;
  font-size: 10px;
  font-weight: 500;
}

.role-permission-section {
  margin-top: 22px;
  border-top: 1px solid #edf0f5;
  padding-top: 20px;
}

.role-permission-title {
  display: flex;
  justify-content: space-between;
  gap: 10px;
}

.role-permission-title h3 {
  margin-bottom: 5px;
}

.role-permission-title p {
  color: #929baa;
  font-size: 10px;
  margin: 0;
}

.role-permission-title > span {
  color: #315efb;
  font-size: 11px;
  font-weight: 750;
  white-space: nowrap;
}

.permission-global-actions {
  display: flex;
  gap: 13px;
  margin: 15px 0;
}

.permission-global-actions button {
  border: 0;
  padding: 0;
  background: transparent;
  color: #315efb;
  font-size: 10px;
  font-weight: 700;
  cursor: pointer;
}

.permission-group {
  margin-bottom: 13px;
  border: 1px solid #e9edf3;
  border-radius: 8px;
  overflow: hidden;
}

.permission-group-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 11px 13px;
  background: #f8faff;
  border-bottom: 1px solid #edf0f5;
}

.permission-group-header strong {
  color: #354158;
  font-size: 11px;
}

.permission-group-header label {
  display: flex;
  align-items: center;
  gap: 5px;
  color: #7d8797;
  font-size: 10px;
  cursor: pointer;
}

.permission-option {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 13px;
  border-bottom: 1px solid #f1f3f7;
  cursor: pointer;
}

.permission-option:last-child {
  border-bottom: 0;
}

.permission-option:hover {
  background: #fafbff;
}

.permission-option input,
.permission-group-header input {
  width: 15px;
  height: 15px;
  accent-color: #315efb;
}

.permission-option strong {
  display: block;
  color: #465268;
  font-size: 11px;
  font-weight: 650;
}

.permission-option small {
  display: block;
  color: #9aa3b1;
  font-size: 9px;
  margin-top: 3px;
}

.permission-empty {
  padding: 20px;
  color: #929baa;
  font-size: 11px;
  text-align: center;
}

.role-drawer-footer {
  position: sticky;
  bottom: -22px;
  display: flex;
  justify-content: flex-end;
  gap: 9px;
  margin: 24px -22px -22px;
  padding: 15px 22px;
  background: white;
  border-top: 1px solid #edf0f5;
}

.role-cancel-btn {
  padding: 10px 16px;
  border: 1px solid #e0e5ed;
  border-radius: 7px;
  background: white;
  color: #586477;
  font-size: 11px;
  font-weight: 650;
  cursor: pointer;
}

@media (max-width: 900px) {
  .roles-summary {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .roles-filters {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 600px) {
  .roles-header,
  .roles-panel-header {
    align-items: flex-start;
    flex-direction: column;
  }

  .roles-summary {
    grid-template-columns: 1fr;
  }

  .roles-filters {
    grid-template-columns: 1fr;
  }

  .role-drawer {
    width: 100%;
  }
}
</style>
