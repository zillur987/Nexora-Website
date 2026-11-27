import { reactive, toRefs } from 'vue'
import { siteApi } from '../lib/cmsApi'

/** Module-level state: the public site fetches settings + services once and shares them. */
const state = reactive({ settings: null, services: [], loading: false, error: null })
let request = null

export function useSiteContent() {
  function load() {
    if (request) return request
    state.loading = true
    request = Promise.all([siteApi.settings(), siteApi.services()])
      .then(([settings, services]) => {
        state.settings = settings
        state.services = services
        state.error = null
      })
      .catch(error => {
        state.error = error
        request = null // allow a retry on next mount
      })
      .finally(() => { state.loading = false })
    return request
  }

  return { ...toRefs(state), load }
}
