import { createApp, reactive } from 'vue'
import ToastContainer from '../components/common/ToastContainer.vue'

/**
 * Dependency-free toastr-style notifications.
 * Self-mounting: the first call creates the container, so no layout changes are needed.
 *
 *   import { toast } from '@/lib/toast'
 *   toast.success('Service created successfully.')
 *
 * Swapping to vue-toastification/vue3-toastify later only means rewriting this file.
 */
const state = reactive({ items: [] })
const timers = new Map()
let mounted = false
let sequence = 0

function ensureMounted() {
  if (mounted || typeof document === 'undefined') return
  const root = document.createElement('div')
  root.id = 'app-toast-root'
  document.body.appendChild(root)
  createApp(ToastContainer, { state, dismiss, pause, resume }).mount(root)
  mounted = true
}

function schedule(item) {
  item.startedAt = Date.now()
  timers.set(item.id, setTimeout(() => dismiss(item.id), item.remaining))
}

function dismiss(id) {
  clearTimeout(timers.get(id))
  timers.delete(id)
  const index = state.items.findIndex(item => item.id === id)
  if (index !== -1) state.items.splice(index, 1)
}

function pause(id) {
  const item = state.items.find(entry => entry.id === id)
  if (!item || item.paused) return
  clearTimeout(timers.get(id))
  item.remaining -= Date.now() - item.startedAt
  item.paused = true
}

function resume(id) {
  const item = state.items.find(entry => entry.id === id)
  if (!item || !item.paused) return
  item.paused = false
  schedule(item)
}

function push(type, message, title, duration = 4000) {
  ensureMounted()
  const item = { id: ++sequence, type, message, title, duration, remaining: duration, paused: false, startedAt: 0 }
  state.items.push(item)
  if (state.items.length > 5) dismiss(state.items[0].id)
  schedule(item)
  return item.id
}

export const toast = {
  success: (message, title = 'Success') => push('success', message, title),
  error: (message, title = 'Error') => push('error', message, title, 6000),
  warning: (message, title = 'Please check') => push('warning', message, title, 5000),
  info: (message, title = 'Info') => push('info', message, title),
  dismiss,
}

export const useToast = () => toast
