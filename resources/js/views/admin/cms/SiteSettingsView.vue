<script setup>
import { onMounted, reactive, ref } from 'vue'
import { settingsApi } from '../../../lib/cmsApi'
import { useAuthStore } from '../../../stores/auth'
import { toast } from '../../../lib/toast'
import { fromServerErrors } from '../../../lib/validation'
import { validateSettings } from '../../../lib/validators/settingsValidator'

/** Schema-driven: a new setting = one line here + one in config/cms.php + one in settingsValidator.js. */
const schema = {
  general: { label: 'General', fields: { site_name: 'Site name', tagline: 'Tagline', footer_text: 'Footer text' } },
  contact: { label: 'Contact', fields: { email: 'Email', phone: 'Phone', whatsapp: 'WhatsApp', address: 'Address' } },
  social: { label: 'Social links', fields: { linkedin: 'LinkedIn URL', facebook: 'Facebook URL', github: 'GitHub URL', x: 'X (Twitter) URL', instagram: 'Instagram URL', youtube: 'YouTube URL' } },
  seo: { label: 'SEO defaults', fields: { meta_title: 'Meta title', meta_description: 'Meta description' } },
}
const textareas = ['footer_text', 'address', 'meta_description']
const requiredFields = ['site_name']

const auth = useAuthStore()
const active = ref('general')
const loading = ref(true)
const saving = ref(false)
const error = ref('')
const errors = ref({})
const values = reactive({ general: {}, contact: {}, social: {}, seo: {} })

function switchTab(key) { active.value = key; errors.value = {}; error.value = '' }
function clear(field) { if (errors.value[field]) { const { [field]: _removed, ...rest } = errors.value; errors.value = rest } }

async function load() {
  loading.value = true; error.value = ''
  try {
    const data = await settingsApi.all()
    Object.keys(schema).forEach(group => { values[group] = { ...data[group] } })
  } catch (e) { error.value = e.response?.data?.message || 'Unable to load settings.' }
  finally { loading.value = false }
}

async function save() {
  const found = validateSettings(active.value, values[active.value])
  if (Object.keys(found).length) {
    errors.value = found
    return toast.warning('Please correct the highlighted fields.', 'Validation')
  }
  saving.value = true; errors.value = {}; error.value = ''
  try {
    values[active.value] = await settingsApi.save(active.value, values[active.value])
    toast.success(`${schema[active.value].label} settings saved successfully.`, 'Settings saved')
  } catch (e) {
    if (e.response?.status === 422) {
      errors.value = fromServerErrors(e.response.data.errors)
      toast.error('The given data was invalid.', 'Validation failed')
    } else toast.error(e.response?.data?.message || 'Unable to save settings.')
  } finally { saving.value = false }
}
onMounted(load)
</script>

<template>
  <section class="sv-page">
    <header class="sv-head">
      <div>
        <nav class="sv-crumbs">Administration <span>/</span> Website Content</nav>
        <h1>Site settings</h1>
        <p>Company details used across the public website.</p>
      </div>
    </header>
    <div v-if="error" class="sv-alert">{{ error }}</div>

    <section class="sv-panel">
      <nav class="sv-tabs"><button v-for="(group, key) in schema" :key="key" type="button" :class="{ 'is-active': active === key }" @click="switchTab(key)">{{ group.label }}</button></nav>
      <p v-if="loading" class="sv-empty">Loading settings…</p>
      <form v-else class="sv-settings" novalidate @submit.prevent="save">
        <label v-for="(label, key) in schema[active].fields" :key="key" :class="['sv-field', { 'has-error': errors[key] }]">
          <span>{{ label }} <i v-if="requiredFields.includes(key)">*</i></span>
          <textarea v-if="textareas.includes(key)" v-model="values[active][key]" class="sv-input" rows="2" @input="clear(key)"></textarea>
          <input v-else v-model="values[active][key]" class="sv-input" @input="clear(key)">
          <small v-if="errors[key]" class="sv-error">{{ errors[key] }}</small>
        </label>
        <div class="sv-settings__actions"><button class="sv-btn sv-btn--primary sv-btn--lg" :disabled="saving || !auth.can('settings.edit')">{{ saving ? 'Saving…' : 'Save changes' }}</button></div>
      </form>
    </section>
  </section>
</template>
