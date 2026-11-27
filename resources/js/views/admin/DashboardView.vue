<script setup>
import { onMounted, ref } from 'vue'
import api from '../../lib/api'

const loading = ref(true)
const error = ref('')
const stats = ref({ users_count: 0, active_users_count: 0, inactive_users_count: 0, roles_count: 0, permissions_count: 0, recent_users: [] })

async function loadDashboard() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await api.get('/dashboard')
    stats.value = data.data
  } catch (e) {
    error.value = e.response?.data?.message || 'Unable to load dashboard data.'
  } finally {
    loading.value = false
  }
}
onMounted(loadDashboard)
</script>

<template>
  <section class="step3-page">
    <div class="step3-heading">
      <div><span class="step3-eyebrow">WORKSPACE OVERVIEW</span><h1>Dashboard</h1><p>Monitor your company workspace at a glance.</p></div>
      <button class="s3-button s3-button-light" @click="loadDashboard">↻ Refresh</button>
    </div>
    <div v-if="error" class="s3-alert">{{ error }}</div>
    <div class="s3-stat-grid">
      <article class="s3-stat-card"><span>Total users</span><strong>{{ loading ? '—' : stats.users_count }}</strong><small>Registered accounts</small></article>
      <article class="s3-stat-card"><span>Active users</span><strong>{{ loading ? '—' : stats.active_users_count }}</strong><small>Can access workspace</small></article>
      <article class="s3-stat-card"><span>Roles</span><strong>{{ loading ? '—' : stats.roles_count }}</strong><small>Access groups</small></article>
      <article class="s3-stat-card"><span>Permissions</span><strong>{{ loading ? '—' : stats.permissions_count }}</strong><small>Available capabilities</small></article>
    </div>
    <section class="s3-panel">
      <div class="s3-panel-heading"><div><h2>Recently added users</h2><p>Latest accounts in your workspace</p></div><RouterLink to="/admin/users" class="s3-text-link">Manage users ↗</RouterLink></div>
      <div class="s3-table-wrap"><table class="s3-table"><thead><tr><th>Name</th><th>Email</th><th>Status</th><th>Joined</th></tr></thead><tbody>
        <tr v-for="user in stats.recent_users" :key="user.id"><td class="s3-name">{{ user.name }}</td><td>{{ user.email }}</td><td><span :class="['s3-status', user.is_active ? 'is-active' : 'is-inactive']">{{ user.is_active ? 'Active' : 'Inactive' }}</span></td><td>{{ new Date(user.created_at).toLocaleDateString() }}</td></tr>
        <tr v-if="!loading && !stats.recent_users.length"><td colspan="4" class="s3-empty">No users found.</td></tr>
      </tbody></table></div>
    </section>
  </section>
</template>
