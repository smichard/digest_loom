<script setup>
import {ref} from 'vue';
import {Menu, X} from 'lucide-vue-next';
import BrandLogo from './BrandLogo.vue';
import AppNav from './AppNav.vue';

// The frame of every signed-in screen: sidebar (logo, navigation, page lists), a header row with the page's
// toolbar or title, and the content region, which is the only scrolling part at desktop width.
// Below md the sidebar sits above the content; `collapsible` hides its lists and the toolbar behind a button.
defineProps({
    // The navigation destination to mark as current
    current: {type: String, default: null},
    shareHref: {type: String, default: 'share'},
    // Page title for the header row on screens without a toolbar
    title: {type: String, default: null},
    // The flip view hides the shell chrome and shows its own overlay
    columnsVisible: {type: Boolean, default: true},
    contentRelative: {type: Boolean, default: false},
    collapsible: {type: Boolean, default: false},
});

const open = ref(false);
</script>

<template>
    <div class="md:flex h-full min-h-0 md:[contain:layout_paint] bg-page text-ink">
        <a href="#main-content"
           class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-button focus:bg-accent focus:px-4 focus:py-2 focus:font-semibold focus:text-accent-contrast">Skip to content</a>
        <slot name="overlay" />

        <aside v-show="columnsVisible"
               class="md:w-72 md:shrink-0 md:overflow-auto md:border-r border-line bg-surface px-6 py-4">
            <div class="flex items-center justify-between">
                <Link href="./" class="block h-9 rounded-button focus-visible:outline-2 focus-visible:outline-ring" aria-label="Digest Loom, posts">
                    <BrandLogo class="h-full" />
                </Link>
                <button v-if="collapsible" type="button"
                        class="md:hidden rounded-button p-2 text-muted hover:bg-hover hover:text-ink"
                        :aria-expanded="open" aria-controls="shell-menu" @click="open = !open">
                    <component :is="open ? X : Menu" />
                    <span class="sr-only">Toggle filters &amp; options</span>
                </button>
            </div>
            <div id="shell-menu" class="mt-4 md:block" :class="{hidden: collapsible && !open}">
                <AppNav :current="current" :share-href="shareHref" />
                <slot name="sidebar" />
            </div>
        </aside>

        <div v-show="columnsVisible" class="md:flex-1 min-w-0 md:flex md:flex-col md:h-full">
            <header class="border-b border-line px-6 md:px-8 py-3 md:block" :class="{hidden: collapsible && !open && $slots.toolbar}">
                <slot name="toolbar">
                    <h1 class="font-heading text-xl font-semibold text-ink">{{ title }}</h1>
                </slot>
            </header>
            <main id="main-content" tabindex="-1" class="md:flex-1 md:overflow-auto px-6 md:px-8 py-4 focus:outline-none"
                  :class="{relative: contentRelative}">
                <slot />
            </main>
        </div>
    </div>
</template>
