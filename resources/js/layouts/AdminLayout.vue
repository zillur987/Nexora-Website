<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAppStore } from '../stores/app'
import { useAuthStore } from '../stores/auth'

const route = useRoute()
const router = useRouter()
const appStore = useAppStore()
const auth = useAuthStore()

const pageTitle = computed(() => ({
  'admin.dashboard': 'Overview',
  'admin.users': 'Users',
  'admin.roles': 'Roles & permissions',
  'admin.services': 'Services',
  'admin.settings': 'Site settings',
}[route.name] || 'Workspace'))

const menuItems = [
  { label: 'Overview', icon: '◫', to: '/admin', permission: 'dashboard.view' },
  { label: 'Users', icon: '♙', to: '/admin/users', permission: 'users.view' },
  { label: 'Roles & permissions', icon: '◇', to: '/admin/roles', permission: 'roles.view' },
  { label: 'Services', icon: '◈', to: '/admin/services', permission: 'services.view' },
  { label: 'Site settings', icon: '⚙', to: '/admin/settings', permission: 'settings.view' },
  { label: 'Website', icon: '◎', to: '/', external: true },
]
const visibleMenuItems = computed(() => menuItems.filter(item => item.external || auth.can(item.permission)))
const isActive = item => !item.external && route.path === item.to

async function handleLogout() {
  try {
    await auth.logout()
    await router.replace({ name: 'login' })
  } catch (error) {
    console.error('Logout failed:', error.response?.data || error)
    window.alert(error.response?.data?.message || 'Unable to sign out. Please try again.')
  }
}
</script>

<template>
  <div class="admin-shell" :class="{ 'sidebar-is-collapsed': appStore.sidebarCollapsed }">
    <aside class="admin-sidebar">
      <RouterLink to="/admin" class="admin-brand"><span class="brand-mark">N</span><span class="admin-brand-copy"><strong>NEXORA</strong><small>CONTROL CENTER</small></span></RouterLink>
      <div class="sidebar-label">WORKSPACE</div>
      <nav class="admin-menu">
        <template v-for="item in visibleMenuItems" :key="item.label">
          <RouterLink v-if="!item.external" :to="item.to" class="admin-menu-link" :class="{ active: isActive(item) }"><span class="menu-icon">{{ item.icon }}</span><span class="menu-text">{{ item.label }}</span></RouterLink>
          <a v-else :href="item.to" class="admin-menu-link"><span class="menu-icon">{{ item.icon }}</span><span class="menu-text">{{ item.label }}</span><span class="menu-external">↗</span></a>
        </template>
      </nav>
      <div class="sidebar-bottom">
        <div class="sidebar-status"><span class="status-dot"></span><span class="menu-text">System operational</span></div>
        <div class="sidebar-user"><div class="user-avatar">{{ (auth.user?.name || 'AD').slice(0, 2).toUpperCase() }}</div><div class="user-meta"><strong>{{ auth.user?.name }}</strong><small>{{ auth.user?.email }}</small></div></div>
        <button class="sidebar-logout" type="button" @click="handleLogout"><span>↪</span><span class="menu-text">Sign out</span></button>
      </div>
    </aside>
    <section class="admin-main">
      <header class="admin-topbar"><div class="topbar-left"><button class="icon-button" @click="appStore.toggleSidebar()" aria-label="Toggle sidebar">☰</button><span class="breadcrumb">Workspace <span>/</span> {{ pageTitle }}</span></div><div class="topbar-right"><span class="topbar-date">{{ auth.user?.name }}</span><div class="topbar-avatar">{{ (auth.user?.name || 'AD').slice(0, 2).toUpperCase() }}</div></div></header>
      <main class="admin-content"><RouterView /></main>
    </section>
  </div>
</template>
