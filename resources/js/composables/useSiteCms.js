import { ref } from 'vue'
import {
  getSiteSettings,
  getSiteServices,
  clearPublicCmsCache,
} from '../lib/publicCms'

const settings = ref(null)
const services = ref([])
const settingsLoading = ref(false)
const servicesLoading = ref(false)
const settingsError = ref('')
const servicesError = ref('')

export function useSiteCms() {
  async function loadSettings({ force = false } = {}) {
    settingsLoading.value = true
    settingsError.value = ''
    try {
      settings.value = await getSiteSettings({ force })
      return settings.value
    } catch (error) {
      settingsError.value = error.response?.data?.message || 'Unable to load website settings.'
      throw error
    } finally {
      settingsLoading.value = false
    }
  }

  async function loadServices({ force = false } = {}) {
    servicesLoading.value = true
    servicesError.value = ''
    try {
      services.value = await getSiteServices({ force })
      return services.value
    } catch (error) {
      servicesError.value = error.response?.data?.message || 'Unable to load services.'
      throw error
    } finally {
      servicesLoading.value = false
    }
  }

  async function refreshAll() {
    clearPublicCmsCache()
    return Promise.allSettled([
      loadSettings({ force: true }),
      loadServices({ force: true }),
    ])
  }

  return {
    settings,
    services,
    settingsLoading,
    servicesLoading,
    settingsError,
    servicesError,
    loadSettings,
    loadServices,
    refreshAll,
  }
}
