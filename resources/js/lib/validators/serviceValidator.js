import { fromServerErrors, rules, validate } from '../validation'

export const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp']
export const IMAGE_MAX_BYTES = 2 * 1024 * 1024

const featureLines = text => text.split('\n').map(line => line.trim()).filter(Boolean)

const schema = {
  title: [rules.required('Title'), rules.max('Title', 120)],
  slug: [rules.slug('Slug'), rules.max('Slug', 140)],
  eyebrow: [rules.max('Eyebrow', 60)],
  short_description: [rules.required('Short description'), rules.max('Short description', 255)],
  description: [rules.max('Full description', 20000)],
  icon: [rules.max('Icon key', 50)],
  featuresText: [
    (value) => {
      const lines = featureLines(value ?? '')
      if (lines.length > 12) return 'You can add up to 12 key features.'
      return lines.some(line => line.length > 120) ? 'Each feature may not be greater than 120 characters.' : null
    },
  ],
  meta_title: [rules.max('Meta title', 70)],
  meta_description: [rules.max('Meta description', 160)],
}

export const validateService = form => validate(form, schema)

export function validateImage(file) {
  if (!file) return null
  if (!IMAGE_TYPES.includes(file.type)) return 'Image must be a JPG, PNG or WebP file.'
  if (file.size > IMAGE_MAX_BYTES) return 'Image may not be larger than 2 MB.'
  return null
}

export const mapServerErrors = bag => fromServerErrors(bag, { features: 'featuresText' })
