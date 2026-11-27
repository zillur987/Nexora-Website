import api from './api'

/**
 * Thin wrappers around the shared axios instance (`lib/api`, base URL `/api/v1`).
 * Keeps endpoint knowledge out of the views.
 */

const multipart = { headers: { 'Content-Type': 'multipart/form-data' } }

function toFormData(payload) {
  const fd = new FormData()
  Object.entries(payload).forEach(([key, value]) => {
    if (value === null || value === undefined || value === '') return
    if (key === 'features') value.forEach(item => fd.append('features[]', item))
    else if (typeof value === 'boolean') fd.append(key, value ? 1 : 0)
    else fd.append(key, value)
  })
  return fd
}

export const siteApi = {
  settings: () => api.get('/site/settings').then(r => r.data.data),
  services: () => api.get('/site/services').then(r => r.data.data),
  service: slug => api.get(`/site/services/${slug}`).then(r => r.data.data),
}

export const servicesApi = {
  list: params => api.get('/services', { params }).then(r => r.data.data),
  summary: () => api.get('/services/summary').then(r => r.data.data),
  create: payload => api.post('/services', toFormData(payload), multipart),
  update(id, payload) {
    const fd = toFormData(payload)
    fd.append('_method', 'PUT') // multipart + PUT is unreliable in PHP, so we spoof it
    return api.post(`/services/${id}`, fd, multipart)
  },
  toggle: id => api.patch(`/services/${id}/toggle`).then(r => r.data.data),
  move: (id, direction) => api.patch(`/services/${id}/move/${direction}`),
  remove: id => api.delete(`/services/${id}`),
}

export const settingsApi = {
  all: () => api.get('/settings').then(r => r.data.data),
  save: (group, values) => api.put(`/settings/${group}`, values).then(r => r.data.data),
}
