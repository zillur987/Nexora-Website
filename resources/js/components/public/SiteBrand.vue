<script setup>
import { onMounted } from 'vue'
import { useSiteCms } from '../../composables/useSiteCms'

const { settings, loadSettings } = useSiteCms()
onMounted(() => {
  if (!settings.value) loadSettings().catch(() => {})
})
</script>

<template>
  <RouterLink to="/" class="site-brand" :aria-label="settings?.general?.site_name || 'Home'">
    <span class="site-brand__name">{{ settings?.general?.site_name || 'Your Company' }}</span>
    <small v-if="settings?.general?.tagline">{{ settings.general.tagline }}</small>
  </RouterLink>
</template>
