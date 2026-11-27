<script setup>
import { ref } from 'vue';

const menuOpen = ref(false);

const navigation = [
    { label: 'Services', href: '#services' },
    { label: 'Why us', href: '#why-us' },
    { label: 'Contact', href: '#contact' },
];
</script>

<template>
    <div class="public-shell">
        <header class="site-header">
            <RouterLink class="brand" to="/" aria-label="Home">
                <span class="brand-mark">N</span>
                <span class="brand-name">NEXORA<span> DIGITAL</span></span>
            </RouterLink>

            <button class="mobile-menu-button" type="button" @click="menuOpen = !menuOpen" aria-label="Toggle navigation">
                <span></span><span></span><span></span>
            </button>

            <nav class="site-nav" :class="{ 'is-open': menuOpen }">
                <a v-for="item in navigation" :key="item.label" :href="item.href" @click="menuOpen = false">
                    {{ item.label }}
                </a>
                <a class="button button-dark nav-cta" href="#contact">Let's talk <span>↗</span></a>
            </nav>
        </header>

        <main>
            <RouterView />
        </main>

        <footer class="site-footer">
            <div class="footer-brand">
                <span class="brand-mark">N</span>
                <strong>NEXORA DIGITAL</strong>
            </div>
            <p>Technology that moves your business forward.</p>
            <span class="footer-copy">© {{ new Date().getFullYear() }} Nexora Digital. All rights reserved.</span>
        </footer>
    </div>
</template>
