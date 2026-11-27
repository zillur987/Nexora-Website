<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { getSiteService } from '../../lib/publicCms'
import SiteSeo from '../../components/public/SiteSeo.vue'

const route = useRoute()
const service = ref(null)
const loading = ref(true)
const error = ref('')

async function load() {
  loading.value = true
  error.value = ''
  service.value = null
  try {
    service.value = await getSiteService(route.params.slug)
  } catch (e) {
    error.value = e.response?.status === 404
      ? 'This service could not be found.'
      : (e.response?.data?.message || 'Unable to load this service.')
  } finally {
    loading.value = false
  }
}
const features = computed(() => Array.isArray(service.value?.features) ? service.value.features : [])
watch(() => route.params.slug, load)
onMounted(load)
</script>

<template>
  <main class="cms-public-page cms-service-detail">
    <SiteSeo
      :title="service?.meta_title || service?.title || 'Service'"
      :description="service?.meta_description || service?.short_description || ''"
      :image="service?.image_url || ''"
    />
    <p v-if="loading" class="cms-state">Loading service…</p>
    <div v-else-if="error" class="cms-state cms-state--error">{{ error }}</div>
    <article v-else-if="service" class="cms-service-detail__content">
      <p v-if="service.eyebrow" class="cms-eyebrow">{{ service.eyebrow }}</p>
      <h1>{{ service.title }}</h1>
      <p class="cms-service-detail__intro">{{ service.short_description }}</p>
      <img v-if="service.image_url" :src="service.image_url" :alt="service.title" class="cms-service-detail__image">
      <div class="cms-service-detail__description">{{ service.description }}</div>
      <section v-if="features.length" class="cms-service-detail__features">
        <h2>What's included</h2>
        <ul><li v-for="(feature, index) in features" :key="index">{{ feature }}</li></ul>
      </section>
    </article>
  </main>
</template>
