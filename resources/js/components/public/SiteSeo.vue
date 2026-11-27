<script setup>
import { onMounted, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useSiteCms } from '../../composables/useSiteCms'

const props = defineProps({
  title: { type: String, default: '' },
  description: { type: String, default: '' },
  image: { type: String, default: '' },
})
const route = useRoute()
const { settings, loadSettings } = useSiteCms()

function setMeta(name, content, attribute = 'name') {
  if (!content) return
  let element = document.head.querySelector(`meta[${attribute}="${name}"]`)
  if (!element) {
    element = document.createElement('meta')
    element.setAttribute(attribute, name)
    document.head.appendChild(element)
  }
  element.setAttribute('content', content)
}

function applySeo() {
  const seo = settings.value?.seo || {}
  const general = settings.value?.general || {}
  const title = props.title || seo.meta_title || general.site_name || document.title
  const description = props.description || seo.meta_description || general.tagline || ''
  document.title = title
  setMeta('description', description)
  setMeta('og:title', title, 'property')
  setMeta('og:description', description, 'property')
  setMeta('og:url', window.location.href, 'property')
  if (props.image) setMeta('og:image', props.image, 'property')
}

watch(
  () => [settings.value, props.title, props.description, props.image, route.fullPath],
  applySeo,
  { deep: true, immediate: true },
)

onMounted(async () => {
  if (!settings.value) {
    try { await loadSettings() } catch { /* Keep page-level fallback metadata. */ }
  }
  applySeo()
})
</script>

<template><span class="sr-only" aria-hidden="true"></span></template>
