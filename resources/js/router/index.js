import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import PublicLayout from '../layouts/PublicLayout.vue'
import AdminLayout from '../layouts/AdminLayout.vue'

const routes = [
  {
    path: '/', component: PublicLayout,
    children: [
      { path: '', name: 'home', component: () => import('../views/public/HomeView.vue') },
      { path: 'services/:slug', name: 'service.show', component: () => import('../views/public/ServiceDetailView.vue') },
    ],
  },
  { path: '/login', name: 'login', component: () => import('../views/auth/LoginView.vue'), meta: { guestOnly: true } },
  {
    path: '/admin', component: AdminLayout, meta: { requiresAuth: true },
    children: [
      { path: '', name: 'admin.dashboard', component: () => import('../views/admin/DashboardView.vue'), meta: { permission: 'dashboard.view' } },
      { path: 'users', name: 'admin.users', component: () => import('../views/admin/users/UserListView.vue'), meta: { permission: 'users.view' } },
      { path: 'roles', name: 'admin.roles', component: () => import('../views/admin/roles/RoleListView.vue'), meta: { permission: 'roles.view' } },
      { path: 'services', name: 'admin.services', component: () => import('../views/admin/cms/ServiceListView.vue'), meta: { permission: 'services.view' } },
      {
          path: 'services',
          name: 'services.index',
          component: () => import(
              '../views/public/ServicesIndexView.vue'
          ),
      },
      {
          path: 'services/:slug',
          name: 'services.show',
          component: () => import(
              '../views/public/ServiceDetailView.vue'
          ),
      },
      { path: 'settings', name: 'admin.settings', component: () => import('../views/admin/cms/SiteSettingsView.vue'), meta: { permission: 'settings.view' } },
    ],
  },
  { path: '/:pathMatch(.*)*', name: 'not-found', component: () => import('../views/NotFoundView.vue') },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior(to, from, saved) {
    if (saved) return saved
    if (to.hash) return { el: to.hash, behavior: 'smooth' }
    return { top: 0, left: 0 }
  },
})

router.beforeEach(async to => {
  const auth = useAuthStore()
  if (!auth.initialized) {
    try { await auth.fetchUser() } catch { auth.initialized = true }
  }
  if (to.meta.requiresAuth && !auth.isAuthenticated) return { name: 'login', query: { redirect: to.fullPath } }
  if (to.meta.guestOnly && auth.isAuthenticated) return { name: 'admin.dashboard' }
  if (to.meta.permission && !auth.can(to.meta.permission)) return { name: 'admin.dashboard' }
  return true
})

export default router
