
<script setup>
import { computed, onMounted, ref } from 'vue'
import { toast } from 'vue3-toastify'
import api from '../../../lib/api'

const users = ref([])
const roles = ref([])

const loading = ref(false)
const saving = ref(false)
const error = ref('')
const showForm = ref(false)
const editingId = ref(null)

const search = ref('')
const status = ref('')
const roleFilter = ref('')
const dateFrom = ref('')
const dateTo = ref('')
const perPage = ref(10)

const sortBy = ref('created_at')
const sortDirection = ref('desc')

const pagination = ref({
  current_page: 1,
  last_page: 1,
  total: 0,
})

const form = ref(emptyForm())
const formErrors = ref({})

function emptyForm() {
  return {
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    roles: [],
    is_active: true,
  }
}

const title = computed(() =>
  editingId.value ? 'Edit user' : 'Create user'
)

// --------------------------------------------------
// FILTERED AND SORTED TABLE DATA
// --------------------------------------------------

const filteredUsers = computed(() => {
  let result = [...users.value]

  if (roleFilter.value) {
    result = result.filter(user =>
      (user.roles || []).some(
        role => String(role.id) === String(roleFilter.value)
      )
    )
  }

  if (dateFrom.value) {
    result = result.filter(user =>
      user.created_at &&
      new Date(user.created_at) >= new Date(`${dateFrom.value}T00:00:00`)
    )
  }

  if (dateTo.value) {
    const endDate = new Date(`${dateTo.value}T23:59:59`)

    result = result.filter(user =>
      user.created_at &&
      new Date(user.created_at) <= endDate
    )
  }

  result.sort((a, b) => {
    let first = a[sortBy.value]
    let second = b[sortBy.value]

    if (sortBy.value === 'name' || sortBy.value === 'email') {
      first = String(first || '').toLowerCase()
      second = String(second || '').toLowerCase()
    }

    if (sortBy.value === 'created_at') {
      first = new Date(first || 0).getTime()
      second = new Date(second || 0).getTime()
    }

    if (sortBy.value === 'is_active') {
      first = Number(Boolean(first))
      second = Number(Boolean(second))
    }

    let comparison = 0

    if (first < second) comparison = -1
    if (first > second) comparison = 1

    return sortDirection.value === 'asc'
      ? comparison
      : -comparison
  })

  return result
})

// --------------------------------------------------
// FRONTEND VALIDATION
// --------------------------------------------------

function validateForm() {
  const errors = {}

  const name = form.value.name.trim()
  const email = form.value.email.trim()
  const password = form.value.password
  const confirmation = form.value.password_confirmation

  if (!name) {
    errors.name = ['Full name is required.']
  } else if (name.length < 2) {
    errors.name = ['Name must be at least 2 characters.']
  }

  if (!email) {
    errors.email = ['Email address is required.']
  } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    errors.email = ['Enter a valid email address.']
  }

  if (!editingId.value && !password) {
    errors.password = ['Password is required.']
  } else if (password && password.length < 8) {
    errors.password = ['Password must be at least 8 characters.']
  }

  if (password && !confirmation) {
    errors.password_confirmation = ['Confirm your password.']
  } else if (password && password !== confirmation) {
    errors.password_confirmation = ['Passwords do not match.']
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
// LOAD USERS
// --------------------------------------------------

async function loadUsers(page = 1) {
  loading.value = true
  error.value = ''

  try {
    const { data } = await api.get('/users', {
      params: {
        page,
        search: search.value,
        status: status.value,
        per_page: perPage.value,
      },
    })

    users.value = data.data.data
    pagination.value = data.data
  } catch (e) {
    error.value =
      e.response?.data?.message || 'Unable to load users.'

    toast.error(error.value)
  } finally {
    loading.value = false
  }
}

// --------------------------------------------------
// LOAD ROLES
// --------------------------------------------------

async function loadRoles() {
  try {
    const { data } = await api.get('/roles')
    roles.value = data.data
  } catch {
    roles.value = []
    toast.warning('Unable to load roles.')
  }
}

// --------------------------------------------------
// SEARCH AND FILTERS
// --------------------------------------------------

function applyFilters() {
  loadUsers(1)
}

function resetFilters() {
  search.value = ''
  status.value = ''
  roleFilter.value = ''
  dateFrom.value = ''
  dateTo.value = ''

  loadUsers(1)
}

// --------------------------------------------------
// SORTING
// --------------------------------------------------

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
// PAGINATION
// --------------------------------------------------

function changePerPage() {
  loadUsers(1)
}

function updateTotal(change) {
  pagination.value.total = Math.max(
    0,
    pagination.value.total + change
  )

  pagination.value.last_page = Math.max(
    1,
    Math.ceil(pagination.value.total / Number(perPage.value))
  )
}

// --------------------------------------------------
// CREATE / EDIT DRAWER
// --------------------------------------------------

function openCreate() {
  editingId.value = null
  form.value = emptyForm()
  formErrors.value = {}
  error.value = ''
  showForm.value = true
}

function openEdit(user) {
  editingId.value = user.id

  form.value = {
    name: user.name || '',
    email: user.email || '',
    password: '',
    password_confirmation: '',
    roles: (user.roles || []).map(role => role.id),
    is_active: Boolean(user.is_active),
  }

  formErrors.value = {}
  error.value = ''
  showForm.value = true
}

// --------------------------------------------------
// LOCAL FILTER MATCHING
// --------------------------------------------------

function matchesFilters(user) {
  const term = search.value.trim().toLowerCase()

  const matchesSearch =
    !term ||
    user.name?.toLowerCase().includes(term) ||
    user.email?.toLowerCase().includes(term)

  const matchesStatus =
    !status.value ||
    (status.value === 'active' && user.is_active) ||
    (status.value === 'inactive' && !user.is_active)

  const matchesRole =
    !roleFilter.value ||
    (user.roles || []).some(
      role => String(role.id) === String(roleFilter.value)
    )

  const createdAt = user.created_at
    ? new Date(user.created_at)
    : null

  const matchesFrom =
    !dateFrom.value ||
    (createdAt && createdAt >= new Date(`${dateFrom.value}T00:00:00`))

  const matchesTo =
    !dateTo.value ||
    (createdAt && createdAt <= new Date(`${dateTo.value}T23:59:59`))

  return (
    matchesSearch &&
    matchesStatus &&
    matchesRole &&
    matchesFrom &&
    matchesTo
  )
}

// --------------------------------------------------
// LOCAL TABLE UPDATE
// --------------------------------------------------

function addUserToTable(user) {
  if (!matchesFilters(user)) {
    return
  }

  pagination.value.current_page = 1

  users.value = [
    user,
    ...users.value.filter(item => item.id !== user.id),
  ].slice(0, Number(perPage.value))

  updateTotal(1)
}

function updateUserInTable(updatedUser) {
  const index = users.value.findIndex(
    user => user.id === updatedUser.id
  )

  if (index === -1) return

  const oldUser = users.value[index]
  const wasMatching = matchesFilters(oldUser)
  const isMatching = matchesFilters(updatedUser)

  if (isMatching) {
    users.value[index] = updatedUser
  } else {
    users.value.splice(index, 1)

    if (wasMatching) {
      updateTotal(-1)
    }
  }
}

// --------------------------------------------------
// SAVE USER
// --------------------------------------------------

async function saveUser() {
  error.value = ''
  formErrors.value = {}

  if (!validateForm()) {
    toast.warning('Please correct the highlighted fields.')
    return
  }

  saving.value = true

  try {
    const payload = {
      ...form.value,
      name: form.value.name.trim(),
      email: form.value.email.trim(),
    }

    if (!payload.password) {
      delete payload.password
      delete payload.password_confirmation
    }

    if (editingId.value) {
      const { data } = await api.put(
        `/users/${editingId.value}`,
        payload
      )

      updateUserInTable(data.data)

      toast.success('User updated successfully.')
    } else {
      const { data } = await api.post('/users', payload)

      addUserToTable(data.data)

      toast.success('User created successfully.')
    }

    showForm.value = false
    form.value = emptyForm()
    formErrors.value = {}

  } catch (e) {
    if (e.response?.status === 422) {
      formErrors.value = e.response.data.errors || {}
      toast.error('Please check the form fields.')
    } else {
      error.value =
        e.response?.data?.message || 'Unable to save user.'

      toast.error(error.value)
    }
  } finally {
    saving.value = false
  }
}

// --------------------------------------------------
// DEACTIVATE USER
// --------------------------------------------------

async function deactivate(user) {
  if (!window.confirm(`Deactivate ${user.name}?`)) return

  try {
    await api.delete(`/users/${user.id}`)

    const index = users.value.findIndex(
      item => item.id === user.id
    )

    if (index !== -1) {
      if (status.value === 'active') {
        users.value.splice(index, 1)
        updateTotal(-1)
      } else {
        users.value[index] = {
          ...users.value[index],
          is_active: false,
        }
      }
    }

    toast.success('User deactivated successfully.')
  } catch (e) {
    toast.error(
      e.response?.data?.message || 'Unable to deactivate user.'
    )
  }
}

// --------------------------------------------------
// CSV EXPORT
// --------------------------------------------------

function exportCSV() {
  if (!filteredUsers.value.length) {
    toast.warning('There are no users to export.')
    return
  }

  const headers = [
    'ID',
    'Name',
    'Email',
    'Roles',
    'Status',
    'Joined Date',
  ]

  const rows = filteredUsers.value.map(user => [
    user.id,
    user.name,
    user.email,
    (user.roles || []).map(role => role.name).join(', '),
    user.is_active ? 'Active' : 'Inactive',
    user.created_at
      ? new Date(user.created_at).toLocaleDateString()
      : '',
  ])

  const escapeCSV = value => {
    const text = String(value ?? '')
    return `"${text.replace(/"/g, '""')}"`
  }

  const csv = [
    headers,
    ...rows,
  ]
    .map(row => row.map(escapeCSV).join(','))
    .join('\r\n')

  const blob = new Blob(
    ['\uFEFF' + csv],
    { type: 'text/csv;charset=utf-8;' }
  )

  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')

  link.href = url
  link.download = `users-${new Date().toISOString().slice(0, 10)}.csv`

  document.body.appendChild(link)
  link.click()
  document.body.removeChild(link)

  URL.revokeObjectURL(url)

  toast.success('CSV exported successfully.')
}

function formatDate(date) {
  if (!date) return '—'

  return new Date(date).toLocaleDateString('en-GB', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  })
}

onMounted(async () => {
  await Promise.all([
    loadUsers(),
    loadRoles(),
  ])
})
</script>

<template>
  <section class="users-page">

    <!-- HEADER -->
    <header class="users-header">
      <div>
        <div class="page-breadcrumb">
          Administration <span>/</span> Access Management
        </div>

        <h1>User Management</h1>

        <p>
          Manage workspace accounts, roles and access permissions.
        </p>
      </div>

      <button
        class="btn-primary"
        @click="openCreate"
      >
        <span>＋</span> Add new user
      </button>
    </header>

    <!-- SUMMARY -->
    <div class="user-summary">
      <div class="summary-card">
        <div class="summary-icon total-icon">♙</div>
        <div>
          <span>Total users</span>
          <strong>{{ pagination.total }}</strong>
        </div>
      </div>

      <div class="summary-card">
        <div class="summary-icon active-icon">✓</div>
        <div>
          <span>Active on this page</span>
          <strong>
            {{ users.filter(user => user.is_active).length }}
          </strong>
        </div>
      </div>

      <div class="summary-card">
        <div class="summary-icon inactive-icon">−</div>
        <div>
          <span>Inactive on this page</span>
          <strong>
            {{ users.filter(user => !user.is_active).length }}
          </strong>
        </div>
      </div>

      <div class="summary-card">
        <div class="summary-icon role-icon">♧</div>
        <div>
          <span>Available roles</span>
          <strong>{{ roles.length }}</strong>
        </div>
      </div>
    </div>

    <!-- ERROR -->
    <div v-if="error" class="users-error">
      {{ error }}
    </div>

    <!-- MAIN TABLE PANEL -->
    <section class="users-panel">

      <div class="panel-heading">
        <div>
          <h2>All users</h2>
          <p>View and manage registered workspace accounts.</p>
        </div>

        <div class="panel-actions">
          <button
            class="btn-outline"
            @click="exportCSV"
          >
            <span>⇩</span> Export CSV
          </button>

          <button
            class="btn-outline"
            @click="loadUsers(pagination.current_page || 1)"
            :disabled="loading"
          >
            ↻ Refresh
          </button>
        </div>
      </div>

      <!-- FILTER TOOLBAR -->
      <div class="filter-section">

        <div class="filter-title">
          <span>⌕</span>
          Filters
        </div>

        <div class="filter-grid">

          <div class="filter-field search-field">
            <label>Search users</label>

            <div class="search-wrapper">
              <span>⌕</span>

              <input
                v-model="search"
                type="search"
                placeholder="Name or email address..."
                @keyup.enter="applyFilters"
              >
            </div>
          </div>

          <div class="filter-field">
            <label>Account status</label>

            <select v-model="status">
              <option value="">All statuses</option>
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
            </select>
          </div>

          <div class="filter-field">
            <label>User role</label>

            <select v-model="roleFilter">
              <option value="">All roles</option>

              <option
                v-for="role in roles"
                :key="role.id"
                :value="String(role.id)"
              >
                {{ role.name }}
              </option>
            </select>
          </div>

          <div class="filter-field">
            <label>Joined from</label>
            <input
              v-model="dateFrom"
              type="date"
            >
          </div>

          <div class="filter-field">
            <label>Joined to</label>
            <input
              v-model="dateTo"
              type="date"
            >
          </div>

        </div>

        <div class="filter-footer">
          <span>
            {{ filteredUsers.length }} matching rows on this page
          </span>

          <div>
            <button
              class="btn-text"
              @click="resetFilters"
            >
              Reset filters
            </button>

            <button
              class="btn-filter"
              @click="applyFilters"
            >
              Apply filters
            </button>
          </div>
        </div>

      </div>

      <!-- TABLE TOOLBAR -->
      <div class="table-toolbar">
        <div>
          <strong>Users directory</strong>
          <span>{{ pagination.total }} total records</span>
        </div>

        <div class="table-toolbar-right">
          <label>Rows per page</label>

          <select
            v-model.number="perPage"
            @change="changePerPage"
          >
            <option :value="10">10</option>
            <option :value="25">25</option>
            <option :value="50">50</option>
            <option :value="100">100</option>
          </select>
        </div>
      </div>

      <!-- TABLE -->
      <div class="modern-table-wrap">
        <table class="modern-table">

          <thead>
            <tr>
              <th>
                <button @click="toggleSort('name')">
                  USER {{ sortIcon('name') }}
                </button>
              </th>

              <th>ROLES</th>

              <th>
                <button @click="toggleSort('is_active')">
                  STATUS {{ sortIcon('is_active') }}
                </button>
              </th>

              <th>
                <button @click="toggleSort('created_at')">
                  JOINED DATE {{ sortIcon('created_at') }}
                </button>
              </th>

              <th class="action-heading">ACTIONS</th>
            </tr>
          </thead>

          <tbody>

            <tr
              v-for="user in filteredUsers"
              :key="user.id"
            >
              <td>
                <div class="modern-user">

                  <div class="modern-avatar">
                    {{ user.name?.charAt(0).toUpperCase() }}
                  </div>

                  <div class="modern-user-info">
                    <strong>{{ user.name }}</strong>
                    <span>{{ user.email }}</span>
                  </div>

                </div>
              </td>

              <td>
                <div class="role-list">
                  <span
                    v-for="role in user.roles || []"
                    :key="role.id"
                    class="modern-role"
                  >
                    {{ role.name }}
                  </span>

                  <span
                    v-if="!user.roles?.length"
                    class="no-role"
                  >
                    No role assigned
                  </span>
                </div>
              </td>

              <td>
                <span
                  :class="[
                    'modern-status',
                    user.is_active ? 'status-active' : 'status-inactive'
                  ]"
                >
                  <span class="status-dot"></span>
                  {{ user.is_active ? 'Active' : 'Inactive' }}
                </span>
              </td>

              <td>
                <span class="joined-date">
                  {{ formatDate(user.created_at) }}
                </span>
              </td>

              <td>
                <div class="row-actions">

                  <button
                    class="action-edit"
                    title="Edit user"
                    @click="openEdit(user)"
                  >
                    Edit
                  </button>

                  <button
                    class="action-deactivate"
                    title="Deactivate user"
                    :disabled="!user.is_active"
                    @click="deactivate(user)"
                  >
                    Deactivate
                  </button>

                </div>
              </td>
            </tr>

            <tr v-if="loading">
              <td colspan="5" class="table-message">
                <span class="loading-spinner"></span>
                Loading users...
              </td>
            </tr>

            <tr v-else-if="!filteredUsers.length">
              <td colspan="5" class="table-message">
                <div class="empty-state">
                  <div>♙</div>
                  <strong>No users found</strong>
                  <span>Try changing your filters or search terms.</span>
                  <button @click="resetFilters">Clear filters</button>
                </div>
              </td>
            </tr>

          </tbody>
        </table>
      </div>

      <!-- PAGINATION -->
      <div class="modern-pagination">

        <span>
          Showing {{ users.length ? ((pagination.current_page - 1) * perPage) + 1 : 0 }}
          to
          {{ Math.min(pagination.current_page * perPage, pagination.total) }}
          of {{ pagination.total }} records
        </span>

        <div class="pagination-buttons">

          <button
            :disabled="pagination.current_page <= 1 || loading"
            @click="loadUsers(pagination.current_page - 1)"
          >
            ← Previous
          </button>

          <span class="page-indicator">
            {{ pagination.current_page }} / {{ pagination.last_page }}
          </span>

          <button
            :disabled="pagination.current_page >= pagination.last_page || loading"
            @click="loadUsers(pagination.current_page + 1)"
          >
            Next →
          </button>

        </div>

      </div>

    </section>

    <!-- DRAWER -->
    <div
      v-if="showForm"
      class="user-drawer-backdrop"
      @click.self="showForm = false"
    >

      <aside class="user-drawer">

        <div class="drawer-header">
          <div>
            <span>USER MANAGEMENT</span>
            <h2>{{ title }}</h2>
            <p>Configure account information and permissions.</p>
          </div>

          <button
            class="drawer-close"
            type="button"
            @click="showForm = false"
          >
            ×
          </button>
        </div>

        <form
          class="user-form"
          novalidate
          @submit.prevent="saveUser"
        >

          <div class="form-section-title">
            Personal information
          </div>

          <label class="form-group">
            Full name

            <input
              v-model="form.name"
              class="form-control"
              placeholder="Enter full name"
              @input="clearFieldError('name')"
            >

            <small v-if="formErrors.name" class="form-error">
              {{ formErrors.name[0] }}
            </small>
          </label>

          <label class="form-group">
            Email address

            <input
              v-model.trim="form.email"
              type="email"
              class="form-control"
              placeholder="Enter email address"
              @input="clearFieldError('email')"
            >

            <small v-if="formErrors.email" class="form-error">
              {{ formErrors.email[0] }}
            </small>
          </label>

          <div class="form-section-title">
            Security
          </div>

          <label class="form-group">
            Password

            <input
              v-model="form.password"
              type="password"
              class="form-control"
              :placeholder="editingId ? 'Leave blank to keep current password' : 'Minimum 8 characters'"
              @input="clearFieldError('password')"
            >

            <small v-if="formErrors.password" class="form-error">
              {{ formErrors.password[0] }}
            </small>
          </label>

          <label class="form-group">
            Confirm password

            <input
              v-model="form.password_confirmation"
              type="password"
              class="form-control"
              placeholder="Confirm password"
              @input="clearFieldError('password_confirmation')"
            >

            <small
              v-if="formErrors.password_confirmation"
              class="form-error"
            >
              {{ formErrors.password_confirmation[0] }}
            </small>
          </label>

          <div class="form-section-title">
            Workspace access
          </div>

          <label class="form-group">
            Assign roles

            <select
              v-model="form.roles"
              class="form-control role-select"
              multiple
            >
              <option
                v-for="role in roles"
                :key="role.id"
                :value="role.id"
              >
                {{ role.name }}
              </option>
            </select>

            <small class="form-hint">
              Hold Ctrl on Windows to select multiple roles.
            </small>

            <small v-if="formErrors.roles" class="form-error">
              {{ formErrors.roles[0] }}
            </small>
          </label>

          <label class="account-toggle">
            <input
              v-model="form.is_active"
              type="checkbox"
            >

            <span>
              <strong>Active account</strong>
              <small>Allow this user to access the workspace.</small>
            </span>
          </label>

          <div class="drawer-footer">
            <button
              type="button"
              class="btn-cancel"
              :disabled="saving"
              @click="showForm = false"
            >
              Cancel
            </button>

            <button
              type="submit"
              class="btn-primary"
              :disabled="saving"
            >
              {{ saving ? 'Saving...' : 'Save user' }}
            </button>
          </div>

        </form>

      </aside>
    </div>

  </section>
</template>

<style scoped>
.users-page {
  color: #202939;
  padding: 4px 0 30px;
  font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
}

.users-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
  margin-bottom: 25px;
}

.page-breadcrumb {
  color: #8b95a5;
  font-size: 12px;
  margin-bottom: 9px;
}

.page-breadcrumb span {
  padding: 0 7px;
}

.users-header h1 {
  font-size: 27px;
  font-weight: 750;
  letter-spacing: -0.8px;
  margin: 0;
}

.users-header p {
  color: #7b8494;
  font-size: 13px;
  margin: 7px 0 0;
}

.btn-primary {
  border: 0;
  border-radius: 8px;
  background: #315efb;
  color: white;
  padding: 11px 17px;
  font-size: 13px;
  font-weight: 650;
  cursor: pointer;
  transition: .2s;
}

.btn-primary:hover {
  background: #244bd4;
  transform: translateY(-1px);
}

.btn-primary:disabled {
  opacity: .6;
  cursor: not-allowed;
}

.user-summary {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 15px;
  margin-bottom: 22px;
}

.summary-card {
  display: flex;
  align-items: center;
  gap: 13px;
  padding: 18px;
  background: white;
  border: 1px solid #e9edf3;
  border-radius: 11px;
}

.summary-card span {
  display: block;
  color: #7c8797;
  font-size: 12px;
  margin-bottom: 5px;
}

.summary-card strong {
  font-size: 23px;
  font-weight: 750;
}

.summary-icon {
  width: 43px;
  height: 43px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  font-size: 21px;
  font-weight: 700;
}

.total-icon {
  background: #edf2ff;
  color: #315efb;
}

.active-icon {
  background: #e9f9f0;
  color: #14965a;
}

.inactive-icon {
  background: #fff2e8;
  color: #d97736;
}

.role-icon {
  background: #f3edff;
  color: #8754d8;
}

.users-panel {
  background: white;
  border: 1px solid #e8edf3;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 3px 12px rgba(30, 45, 75, .025);
}

.panel-heading {
  padding: 21px 22px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 15px;
}

.panel-heading h2 {
  font-size: 16px;
  font-weight: 720;
  margin: 0;
}

.panel-heading p {
  color: #8a94a3;
  font-size: 12px;
  margin: 5px 0 0;
}

.panel-actions {
  display: flex;
  gap: 9px;
}

.btn-outline {
  border: 1px solid #e1e6ee;
  background: white;
  color: #465268;
  padding: 9px 13px;
  border-radius: 7px;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.btn-outline:hover {
  background: #f7f9fc;
  border-color: #cbd5e1;
}

.filter-section {
  padding: 17px 22px 14px;
  background: #f8faff;
  border-top: 1px solid #edf0f5;
  border-bottom: 1px solid #edf0f5;
}

.filter-title {
  font-size: 12px;
  font-weight: 700;
  margin-bottom: 13px;
  color: #465268;
}

.filter-title span {
  margin-right: 6px;
  font-size: 16px;
}

.filter-grid {
  display: grid;
  grid-template-columns: 1.6fr 1fr 1fr 1fr 1fr;
  gap: 12px;
}

.filter-field label {
  display: block;
  font-size: 11px;
  color: #667085;
  font-weight: 650;
  margin-bottom: 7px;
}

.filter-field input,
.filter-field select {
  width: 100%;
  height: 38px;
  padding: 0 10px;
  border: 1px solid #e0e5ed;
  border-radius: 7px;
  background: white;
  color: #344054;
  font-size: 12px;
  outline: none;
  box-sizing: border-box;
}

.filter-field input:focus,
.filter-field select:focus {
  border-color: #7290ff;
  box-shadow: 0 0 0 3px rgba(49, 94, 251, .08);
}

.search-wrapper {
  display: flex;
  align-items: center;
  height: 38px;
  border: 1px solid #e0e5ed;
  border-radius: 7px;
  background: white;
  padding: 0 10px;
}

.search-wrapper:focus-within {
  border-color: #7290ff;
  box-shadow: 0 0 0 3px rgba(49, 94, 251, .08);
}

.search-wrapper span {
  color: #929cac;
  font-size: 18px;
  margin-right: 7px;
}

.search-wrapper input {
  border: 0;
  outline: none;
  box-shadow: none !important;
  padding: 0;
  height: 34px;
}

.filter-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: 13px;
}

.filter-footer > span {
  color: #8993a3;
  font-size: 11px;
}

.filter-footer > div {
  display: flex;
  align-items: center;
  gap: 15px;
}

.btn-text {
  border: 0;
  background: transparent;
  color: #667085;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.btn-filter {
  background: #315efb;
  border: 0;
  border-radius: 6px;
  color: white;
  padding: 8px 15px;
  font-size: 12px;
  font-weight: 650;
  cursor: pointer;
}

.table-toolbar {
  padding: 17px 22px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.table-toolbar > div:first-child {
  display: flex;
  align-items: center;
  gap: 10px;
}

.table-toolbar strong {
  font-size: 13px;
  font-weight: 700;
}

.table-toolbar > div:first-child span {
  color: #98a1af;
  font-size: 11px;
}

.table-toolbar-right {
  display: flex;
  align-items: center;
  gap: 9px;
}

.table-toolbar-right label {
  color: #7d8797;
  font-size: 11px;
}

.table-toolbar-right select {
  height: 31px;
  padding: 0 8px;
  border: 1px solid #e1e6ee;
  border-radius: 6px;
  font-size: 12px;
  background: white;
}

.modern-table-wrap {
  width: 100%;
  overflow-x: auto;
}

.modern-table {
  width: 100%;
  border-collapse: collapse;
  min-width: 800px;
}

.modern-table thead {
  background: #f8f9fc;
}

.modern-table th {
  padding: 12px 18px;
  text-align: left;
  color: #8791a1;
  font-size: 10px;
  font-weight: 750;
  letter-spacing: .5px;
  border-top: 1px solid #edf0f5;
  border-bottom: 1px solid #edf0f5;
  white-space: nowrap;
}

.modern-table th button {
  border: 0;
  padding: 0;
  background: transparent;
  color: inherit;
  font: inherit;
  letter-spacing: inherit;
  cursor: pointer;
}

.modern-table th button:hover {
  color: #315efb;
}

.modern-table td {
  padding: 14px 18px;
  border-bottom: 1px solid #f0f2f6;
  font-size: 12px;
  color: #465268;
  vertical-align: middle;
}

.modern-table tbody tr {
  transition: background .15s;
}

.modern-table tbody tr:hover {
  background: #fafbff;
}

.modern-user {
  display: flex;
  align-items: center;
  gap: 11px;
  min-width: 190px;
}

.modern-avatar {
  width: 36px;
  height: 36px;
  flex-shrink: 0;
  display: grid;
  place-items: center;
  border-radius: 9px;
  background: #edf2ff;
  color: #315efb;
  font-size: 14px;
  font-weight: 750;
}

.modern-user-info strong {
  display: block;
  color: #293449;
  font-size: 12px;
  font-weight: 700;
}

.modern-user-info span {
  display: block;
  color: #929baa;
  font-size: 11px;
  margin-top: 4px;
}

.role-list {
  display: flex;
  flex-wrap: wrap;
  gap: 5px;
}

.modern-role {
  display: inline-block;
  padding: 5px 8px;
  background: #f0f3ff;
  border-radius: 5px;
  color: #5269b8;
  font-size: 10px;
  font-weight: 650;
}

.no-role {
  color: #a1a8b3;
  font-size: 11px;
}

.modern-status {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 5px 9px;
  border-radius: 20px;
  font-size: 10px;
  font-weight: 700;
}

.status-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
}

.status-active {
  background: #eaf8f0;
  color: #16844d;
}

.status-active .status-dot {
  background: #20a464;
}

.status-inactive {
  background: #fff0ef;
  color: #cf4b47;
}

.status-inactive .status-dot {
  background: #dc5b56;
}

.joined-date {
  color: #687386;
  font-size: 11px;
  white-space: nowrap;
}

.row-actions {
  display: flex;
  align-items: center;
  gap: 12px;
}

.action-edit,
.action-deactivate {
  border: 0;
  background: transparent;
  font-size: 11px;
  font-weight: 650;
  cursor: pointer;
  padding: 4px 0;
}

.action-edit {
  color: #315efb;
}

.action-deactivate {
  color: #d45d5d;
}

.action-deactivate:disabled {
  color: #c2c7d0;
  cursor: not-allowed;
}

.table-message {
  text-align: center !important;
  padding: 35px !important;
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
}

.empty-state > div {
  width: 45px;
  height: 45px;
  border-radius: 50%;
  display: grid;
  place-items: center;
  background: #f1f4f9;
  color: #7c8aa5;
  font-size: 22px;
}

.empty-state strong {
  color: #344054;
  font-size: 13px;
}

.empty-state span {
  color: #98a1af;
  font-size: 11px;
}

.empty-state button {
  margin-top: 6px;
  border: 0;
  background: transparent;
  color: #315efb;
  cursor: pointer;
  font-size: 11px;
  font-weight: 650;
}

.modern-pagination {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 15px 22px;
  border-top: 1px solid #edf0f5;
}

.modern-pagination > span {
  color: #8993a3;
  font-size: 11px;
}

.pagination-buttons {
  display: flex;
  align-items: center;
  gap: 9px;
}

.pagination-buttons button {
  background: white;
  border: 1px solid #e1e6ee;
  border-radius: 6px;
  padding: 7px 11px;
  color: #536075;
  font-size: 11px;
  cursor: pointer;
}

.pagination-buttons button:disabled {
  opacity: .45;
  cursor: not-allowed;
}

.page-indicator {
  color: #536075;
  font-size: 11px;
  font-weight: 650;
}

.users-error {
  margin-bottom: 15px;
  background: #fff1f0;
  border: 1px solid #ffdbd8;
  color: #c34440;
  border-radius: 8px;
  padding: 11px 14px;
  font-size: 12px;
}

/* DRAWER */

.user-drawer-backdrop {
  position: fixed;
  inset: 0;
  z-index: 1000;
  display: flex;
  justify-content: flex-end;
  background: rgba(16, 24, 40, .45);
  backdrop-filter: blur(2px);
}

.user-drawer {
  width: 480px;
  max-width: 100%;
  height: 100%;
  overflow-y: auto;
  background: white;
  box-shadow: -10px 0 35px rgba(16, 24, 40, .12);
}

.drawer-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  padding: 25px;
  border-bottom: 1px solid #edf0f5;
}

.drawer-header > div > span {
  color: #315efb;
  font-size: 10px;
  font-weight: 750;
  letter-spacing: .8px;
}

.drawer-header h2 {
  margin: 7px 0 5px;
  font-size: 21px;
  font-weight: 750;
}

.drawer-header p {
  color: #8b95a5;
  font-size: 11px;
  margin: 0;
}

.drawer-close {
  width: 32px;
  height: 32px;
  border: 0;
  border-radius: 7px;
  background: #f3f5f8;
  color: #586477;
  font-size: 22px;
  cursor: pointer;
}

.user-form {
  padding: 22px 25px;
}

.form-section-title {
  color: #354158;
  font-size: 12px;
  font-weight: 750;
  padding-bottom: 11px;
  margin: 6px 0 16px;
  border-bottom: 1px solid #edf0f5;
}

.form-group {
  display: block;
  margin-bottom: 17px;
  color: #485469;
  font-size: 11px;
  font-weight: 650;
}

.form-control {
  display: block;
  box-sizing: border-box;
  width: 100%;
  height: 41px;
  margin-top: 7px;
  padding: 0 12px;
  border: 1px solid #e0e5ed;
  border-radius: 7px;
  outline: none;
  background: white;
  color: #344054;
  font-size: 12px;
  font-weight: 400;
  transition: .2s;
}

.form-control:focus {
  border-color: #7290ff;
  box-shadow: 0 0 0 3px rgba(49, 94, 251, .08);
}

.role-select {
  height: 105px;
  padding: 8px;
}

.form-error {
  display: block;
  color: #dc4c4c;
  font-size: 10px;
  margin-top: 6px;
  font-weight: 500;
}

.form-hint {
  display: block;
  color: #929baa;
  font-size: 10px;
  margin-top: 6px;
}

.account-toggle {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 13px;
  background: #f8faff;
  border: 1px solid #e9eef8;
  border-radius: 8px;
  cursor: pointer;
}

.account-toggle input {
  width: 16px;
  height: 16px;
  accent-color: #315efb;
}

.account-toggle strong {
  display: block;
  font-size: 11px;
  color: #354158;
}

.account-toggle small {
  display: block;
  margin-top: 4px;
  font-size: 10px;
  color: #8b95a5;
}

.drawer-footer {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  padding-top: 23px;
  margin-top: 22px;
  border-top: 1px solid #edf0f5;
}

.btn-cancel {
  padding: 10px 17px;
  border: 1px solid #e0e5ed;
  border-radius: 7px;
  background: white;
  color: #586477;
  font-size: 12px;
  font-weight: 650;
  cursor: pointer;
}

@media (max-width: 1050px) {
  .filter-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }

  .search-field {
    grid-column: span 2;
  }
}

@media (max-width: 760px) {
  .users-header {
    align-items: flex-start;
    flex-direction: column;
  }

  .user-summary {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .panel-heading {
    align-items: flex-start;
    flex-direction: column;
  }

  .filter-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .search-field {
    grid-column: span 2;
  }

  .filter-footer,
  .modern-pagination {
    align-items: flex-start;
    flex-direction: column;
    gap: 12px;
  }

  .table-toolbar {
    align-items: flex-start;
    gap: 12px;
    flex-direction: column;
  }
}

@media (max-width: 480px) {
  .user-summary {
    grid-template-columns: 1fr;
  }

  .filter-grid {
    grid-template-columns: 1fr;
  }

  .search-field {
    grid-column: span 1;
  }

  .panel-actions {
    flex-wrap: wrap;
  }

  .user-drawer {
    width: 100%;
  }
}
</style>
