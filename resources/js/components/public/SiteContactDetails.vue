<script setup>
import { onMounted } from 'vue'
import { useSiteCms } from '../../composables/useSiteCms'

const { settings, loadSettings } = useSiteCms()
const social = () => settings.value?.social || {}
const contact = () => settings.value?.contact || {}

onMounted(() => {
  if (!settings.value) loadSettings().catch(() => {})
})
</script>

<template>
  <div class="cms-contact">
    <a v-if="contact().email" :href="`mailto:${contact().email}`">{{ contact().email }}</a>
    <a v-if="contact().phone" :href="`tel:${contact().phone.replace(/[^+\d]/g, '')}`">{{ contact().phone }}</a>
    <a v-if="contact().whatsapp" :href="`https://wa.me/${contact().whatsapp.replace(/\D/g, '')}`" target="_blank" rel="noopener noreferrer">WhatsApp</a>
    <p v-if="contact().address">{{ contact().address }}</p>
    <nav v-if="Object.values(social()).some(Boolean)" class="cms-social" aria-label="Social media">
      <template v-for="(url, network) in social()" :key="network">
        <a v-if="url" :href="url" target="_blank" rel="noopener noreferrer">{{ network }}</a>
      </template>
    </nav>
  </div>
</template>
