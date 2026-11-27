
<script setup>
import { computed, onMounted } from 'vue'
import { useSiteCms } from '../../composables/useSiteCms'
import SiteSeo from '../../components/public/SiteSeo.vue'

// CMS data
const {
    settings,
    services,
    servicesLoading,
    servicesError,
    loadSettings,
    loadServices,
} = useSiteCms()

// Default content is used only when CMS fields are not configured.
const defaults = {
    heroEyebrow: 'DIGITAL PARTNER FOR AMBITIOUS TEAMS',
    heroTitleLine1: 'Build what’s next.',
    heroTitleLine2: 'Make it matter.',
    heroDescription:
        'We turn complex business challenges into clear digital experiences, powerful software and smarter ways of working.',
    heroCtaText: 'Start a project',
    heroCtaUrl: '#contact',
    heroSecondaryText: 'Explore our services',
    approachEyebrow: 'A BETTER WAY TO BUILD',
    approachTitleLine1: 'Good technology',
    approachTitleLine2: 'starts with',
    approachTitleHighlight: 'good thinking.',
    approachDescription:
        'We work alongside your team to understand the problem, make deliberate decisions and deliver solutions that are ready to grow with you.',
    benefits: [
        'Business-first discovery and clear project goals',
        'Maintainable architecture and thoughtful engineering',
        'Transparent communication from start to launch',
    ],
}

// Settings sections
const general = computed(() => settings.value?.general || {})
const contact = computed(() => settings.value?.contact || {})

// Homepage configuration.
// These fields can be added to the backend CMS settings.
const home = computed(() => general.value.homepage || {})

const hero = computed(() => ({
    eyebrow: home.value.hero_eyebrow || defaults.heroEyebrow,
    titleLine1: home.value.hero_title_line1 || defaults.heroTitleLine1,
    titleLine2: home.value.hero_title_line2 || defaults.heroTitleLine2,
    description: home.value.hero_description || defaults.heroDescription,
    ctaText: home.value.hero_cta_text || defaults.heroCtaText,
    ctaUrl: home.value.hero_cta_url || defaults.heroCtaUrl,
    secondaryText:
        home.value.hero_secondary_text || defaults.heroSecondaryText,
}))

const approach = computed(() => ({
    eyebrow: home.value.approach_eyebrow || defaults.approachEyebrow,
    titleLine1: home.value.approach_title_line1 || defaults.approachTitleLine1,
    titleLine2: home.value.approach_title_line2 || defaults.approachTitleLine2,
    titleHighlight:
        home.value.approach_title_highlight || defaults.approachTitleHighlight,
    description:
        home.value.approach_description || defaults.approachDescription,
    benefits: Array.isArray(home.value.benefits)
        ? home.value.benefits
        : defaults.benefits,
}))

// Map API service records to the existing homepage card design.
const homepageServices = computed(() => {
    return services.value.slice(0, 6).map((service, index) => ({
        id: service.id || service.slug,
        number: String(index + 1).padStart(2, '0'),
        title: service.title,
        description:
            service.short_description || service.description || '',
        tag: service.eyebrow || service.category || 'Our services',
        slug: service.slug,
    }))
})

const companyName = computed(
    () => general.value.site_name || 'Your Company'
)

const companyEmail = computed(
    () => contact.value.email || 'hello@example.com'
)

// Load settings and services when homepage opens.
onMounted(async () => {
    await Promise.allSettled([
        loadSettings(),
        loadServices(),
    ])
})
</script>

<template>
    <main class="home-page">

        <SiteSeo
            :title="general.site_name || 'Home'"
            :description="general.tagline || hero.description"
        />

        <!-- HERO SECTION -->
        <section class="hero-section">
            <div class="hero-grid"></div>

            <div class="hero-content">
                <div class="eyebrow">
                    <span class="eyebrow-dot"></span>
                    {{ hero.eyebrow }}
                </div>

                <h1>
                    {{ hero.titleLine1 }}<br>
                    <span>{{ hero.titleLine2 }}</span>
                </h1>

                <p class="hero-description">
                    {{ hero.description }}
                </p>

                <div class="hero-actions">
                    <a
                        :href="hero.ctaUrl"
                        class="button button-primary"
                    >
                        {{ hero.ctaText }}
                        <span>↗</span>
                    </a>

                    <a href="#services" class="text-link">
                        {{ hero.secondaryText }}
                        <span>↓</span>
                    </a>
                </div>

                <div class="hero-proof">
                    <div class="proof-line"></div>
                    <span>Strategy</span>
                    <i>·</i>
                    <span>Design</span>
                    <i>·</i>
                    <span>Engineering</span>
                    <i>·</i>
                    <span>Growth</span>
                </div>
            </div>

            <div class="hero-visual" aria-hidden="true">
                <div class="visual-orbit orbit-one"></div>
                <div class="visual-orbit orbit-two"></div>

                <div class="visual-core">
                    <span>N</span>
                    <small>IDEAS INTO IMPACT</small>
                </div>

                <div class="floating-card card-top">
                    <span class="mini-dot"></span>
                    Digital products
                </div>

                <div class="floating-card card-bottom">
                    <strong>01 / 04</strong>
                    <span>Think. Build. Evolve.</span>
                </div>

                <div class="visual-cross cross-one">+</div>
                <div class="visual-cross cross-two">+</div>
            </div>

            <div class="hero-bottom-note">
                <span>SCROLL TO EXPLORE</span>
                <span class="note-line"></span>
                <span>01 — 04</span>
            </div>
        </section>

        <!-- DYNAMIC SERVICES -->
        <section id="services" class="section services-section">
            <div class="section-heading">
                <div>
                    <div class="eyebrow eyebrow-dark">
                        WHAT WE DO
                    </div>

                    <h2>
                        Technology built around<br>
                        <span>your ambition.</span>
                    </h2>
                </div>

                <p>
                    From the first idea to long-term growth, we bring
                    the right mix of strategy, creativity and engineering.
                </p>
            </div>

            <!-- Loading -->
            <div
                v-if="servicesLoading && !services.length"
                class="service-grid"
            >
                <div
                    v-for="n in 3"
                    :key="n"
                    class="service-card"
                >
                    <div class="service-card-top">
                        <span>0{{ n }}</span>
                    </div>
                    <p>Loading service...</p>
                </div>
            </div>

            <!-- Error -->
            <div
                v-else-if="servicesError && !services.length"
                class="service-empty"
            >
                Unable to load services right now.
                Please try again later.
            </div>

            <!-- Empty -->
            <div
                v-else-if="!homepageServices.length"
                class="service-empty"
            >
                Our services will be published here soon.
            </div>

            <!-- Services from Laravel API -->
            <div v-else class="service-grid">
                <article
                    v-for="service in homepageServices"
                    :key="service.id"
                    class="service-card"
                >
                    <div class="service-card-top">
                        <span>{{ service.number }}</span>

                        <RouterLink
                            :to="{
                                name: 'services.show',
                                params: { slug: service.slug }
                            }"
                            class="service-arrow"
                            :aria-label="'View ' + service.title"
                        >
                            ↗
                        </RouterLink>
                    </div>

                    <div>
                        <span class="service-tag">
                            {{ service.tag }}
                        </span>

                        <h3>{{ service.title }}</h3>

                        <p>{{ service.description }}</p>
                    </div>
                </article>
            </div>

            <div
                v-if="services.length > 6"
                class="services-view-all"
            >
                <RouterLink :to="{ name: 'services.index' }">
                    View all services ↗
                </RouterLink>
            </div>
        </section>

        <!-- WHY CHOOSE US -->
        <section id="why-us" class="section approach-section">
            <div class="approach-copy">
                <div class="eyebrow">
                    {{ approach.eyebrow }}
                </div>

                <h2>
                    {{ approach.titleLine1 }}<br>
                    {{ approach.titleLine2 }}
                    <span>{{ approach.titleHighlight }}</span>
                </h2>

                <p>{{ approach.description }}</p>

                <a href="#contact" class="button button-light">
                    Talk to our team
                    <span>↗</span>
                </a>
            </div>

            <div class="approach-list">
                <div
                    v-for="(benefit, index) in approach.benefits"
                    :key="index"
                    class="approach-item"
                >
                    <span>
                        {{ String(index + 1).padStart(2, '0') }}
                    </span>

                    <p>{{ benefit }}</p>

                    <b>↗</b>
                </div>
            </div>
        </section>

        <!-- CONTACT -->
        <section id="contact" class="section contact-section">
            <div class="eyebrow eyebrow-dark">
                HAVE A PROJECT IN MIND?
            </div>

            <div class="contact-row">
                <h2>
                    Let’s make<br>
                    <span>something great.</span>
                </h2>

                <a
                    class="button button-dark"
                    :href="`mailto:${companyEmail}`"
                >
                    Start a conversation
                    <span>↗</span>
                </a>
            </div>

            <p class="contact-note">
                {{ general.footer_text ||
                    `Let's build something meaningful together at ${companyName}.`
                }}
            </p>

            <div class="contact-details">
                <a
                    v-if="contact.email"
                    :href="`mailto:${contact.email}`"
                >
                    {{ contact.email }}
                </a>

                <a
                    v-if="contact.phone"
                    :href="`tel:${contact.phone}`"
                >
                    {{ contact.phone }}
                </a>

                <span v-if="contact.address">
                    {{ contact.address }}
                </span>
            </div>
        </section>

    </main>
</template>
