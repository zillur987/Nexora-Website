<script setup>
import { onMounted } from 'vue'
import { useSiteCms } from '../../composables/useSiteCms'

const props = defineProps({
  limit: { type: Number, default: 6 },
  title: { type: String, default: 'Services built around your business' },
  subtitle: { type: String, default: 'Technology, design and digital solutions to help your business grow.' },
})
const { services, servicesLoading, servicesError, loadServices } = useSiteCms()
const visibleServices = () => services.value.slice(0, props.limit)

onMounted(() => {
  if (!services.value.length) loadServices().catch(() => {})
})
</script>

<template>
  <section class="cms-services" aria-labelledby="cms-services-title">
    <div class="cms-services__heading">
      <p class="cms-eyebrow">WHAT WE DO</p>
      <h2 id="cms-services-title">{{ title }}</h2>
      <p>{{ subtitle }}</p>
    </div>

    <div v-if="servicesLoading && !services.length" class="cms-state">Loading services…</div>
    <div v-else-if="servicesError && !services.length" class="cms-state cms-state--error">{{ servicesError }}</div>
    <div v-else-if="!services.length" class="cms-state">Our services will be published here soon.</div>

    <div v-else class="cms-services__grid">
      <article v-for="service in visibleServices()" :key="service.id || service.slug" class="cms-service-card">
        <img v-if="service.image_url" :src="service.image_url" :alt="service.title" class="cms-service-card__image" loading="lazy">
        <div v-else class="cms-service-card__icon" aria-hidden="true">{{ service.icon || service.title?.slice(0, 1) || '✦' }}</div>
        <p v-if="service.eyebrow" class="cms-eyebrow">{{ service.eyebrow }}</p>
        <h3>{{ service.title }}</h3>
        <p>{{ service.short_description }}</p>
        <RouterLink :to="{ name: 'services.show', params: { slug: service.slug } }" class="cms-service-card__link">
          Explore service <span aria-hidden="true">→</span>
        </RouterLink>
      </article>
    </div>
    <div v-if="services.length > limit" class="cms-services__more">
      <RouterLink :to="{ name: 'services.index' }">View all services →</RouterLink>
    </div>
  </section>
</template>
