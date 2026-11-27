<script setup>
import { onMounted } from 'vue'
import { useSiteCms } from '../../composables/useSiteCms'
import ServicesSection from '../../components/public/ServicesSection.vue'
import SiteSeo from '../../components/public/SiteSeo.vue'

const { loadServices } = useSiteCms()
onMounted(() => loadServices().catch(() => {}))
</script>

<template>
  <main class="cms-public-page">
    <SiteSeo title="Our Services" description="Explore our software, web development and digital services." />
    <ServicesSection :limit="1000" title="Our services" subtitle="Explore the services and solutions we provide." />
  </main>
</template>
