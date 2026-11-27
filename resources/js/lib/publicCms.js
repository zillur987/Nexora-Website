import api from './api'

let settingsRequest = null
let servicesRequest = null

const unwrap = response => response?.data?.data ?? response?.data ?? null

export function getSiteSettings({ force = false } = {}) {
  if (force || !settingsRequest) {
    settingsRequest = api.get('/site/settings')
      .then(unwrap)
      .catch(error => {
        settingsRequest = null
        throw error
      })
  }
  return settingsRequest
}

export function getSiteServices({ force = false } = {}) {
  if (force || !servicesRequest) {
    servicesRequest = api.get('/site/services')
      .then(unwrap)
      .then(payload => {
        if (Array.isArray(payload)) return payload
        if (Array.isArray(payload?.data)) return payload.data
        return []
      })
      .catch(error => {
        servicesRequest = null
        throw error
      })
  }
  return servicesRequest
}

export async function getSiteService(slug) {
  const response = await api.get(`/site/services/${encodeURIComponent(slug)}`)
  return unwrap(response)
}

export function clearPublicCmsCache() {
  settingsRequest = null
  servicesRequest = null
}
