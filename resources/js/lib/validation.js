/**
 * Tiny, dependency-free validation helpers.
 * A rule is a function (value, allValues) => string | null.
 * Mirrors the Laravel Form Request rules so users get instant feedback,
 * while the server stays the source of truth.
 */
const text = value => String(value ?? '').trim()

export const rules = {
  required: label => value => (text(value) ? null : `${label} is required.`),
  max: (label, limit) => value => (String(value ?? '').length > limit ? `${label} may not be greater than ${limit} characters.` : null),
  slug: label => value => (!text(value) || /^[A-Za-z0-9_-]+$/.test(text(value)) ? null : `${label} may only contain letters, numbers, dashes and underscores.`),
  email: label => value => (!text(value) || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(text(value)) ? null : `${label} must be a valid email address.`),
  url: label => value => {
    if (!text(value)) return null
    try { const url = new URL(text(value)); return ['http:', 'https:'].includes(url.protocol) ? null : `${label} must start with http:// or https://.` }
    catch { return `${label} must be a valid URL.` }
  },
}

/** Runs every rule per field and keeps the first message. Returns { field: message }. */
export function validate(values, schema) {
  const errors = {}
  for (const [field, checks] of Object.entries(schema)) {
    for (const check of checks) {
      const message = check(values[field], values)
      if (message) { errors[field] = message; break }
    }
  }
  return errors
}

/** Laravel `{ errors: { field: [msg] } }` -> `{ field: msg }` */
export function fromServerErrors(bag = {}, aliases = {}) {
  const flat = {}
  Object.entries(bag).forEach(([key, messages]) => {
    const field = Object.entries(aliases).find(([prefix]) => key === prefix || key.startsWith(`${prefix}.`))?.[1] ?? key
    flat[field] ||= messages[0]
  })
  return flat
}
