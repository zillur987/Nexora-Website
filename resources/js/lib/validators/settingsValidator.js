import { rules, validate } from '../validation'

/** Keep in sync with config/cms.php → settings. */
const schemas = {
  general: {
    site_name: [rules.required('Site name'), rules.max('Site name', 80)],
    tagline: [rules.max('Tagline', 160)],
    footer_text: [rules.max('Footer text', 255)],
  },
  contact: {
    email: [rules.email('Email'), rules.max('Email', 120)],
    phone: [rules.max('Phone', 40)],
    whatsapp: [rules.max('WhatsApp', 40)],
    address: [rules.max('Address', 255)],
  },
  social: Object.fromEntries(['linkedin', 'facebook', 'github', 'x', 'instagram', 'youtube']
    .map(key => [key, [rules.url('This link'), rules.max('This link', 255)]])),
  seo: {
    meta_title: [rules.max('Meta title', 70)],
    meta_description: [rules.max('Meta description', 160)],
  },
}

export const validateSettings = (group, values) => validate(values, schemas[group] ?? {})
