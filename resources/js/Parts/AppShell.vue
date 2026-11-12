<script setup>
import {ref} from 'vue';
import {SlidersHorizontal} from 'lucide-vue-next';
import BrandLogo from './BrandLogo.vue';
import AppNav from './AppNav.vue';
import BottomNav from './BottomNav.vue';
import FilterSheet from './FilterSheet.vue';
import MobileHeader from './MobileHeader.vue';

// The frame of every signed-in screen. At desktop width: a sidebar (logo, navigation, page lists), a header row
// with the page's toolbar or title, and the content region, which is the only scrolling part. At phone width: a
// compact header, the content, and a bottom navigation bar; with `collapsible` the toolbar and the lists move
// into a sheet opened from the header.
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

const sheetOpen = ref(false);
</script>

<template>
    <div class="md:flex h-full min-h-0 md:[contain:layout_paint] bg-page text-ink">
        <a href="#main-content"
           class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-button focus:bg-accent focus:px-4 focus:py-2 focus:font-semibold focus:text-accent-contrast focus:outline-2 focus:outline-offset-2 focus:outline-ring">Skip to content</a>
        <slot name="overlay" />

        <aside v-show="columnsVisible"
               class="hidden md:block md:w-80 md:shrink-0 md:overflow-auto md:border-r border-line bg-surface px-6 py-4">
            <Link href="./" class="block h-9 rounded-button focus-visible:outline-2 focus-visible:outline-ring" aria-label="Digest Loom, posts">
                <BrandLogo class="h-full" />
            </Link>
            <div class="mt-4">
                <AppNav :current="current" :share-href="shareHref" />
                <slot name="sidebar" />
            </div>
        </aside>

        <div v-show="columnsVisible" class="md:flex-1 min-w-0 md:flex md:flex-col md:h-full">
            <MobileHeader>
                <button v-if="collapsible" type="button"
                        class="flex min-h-11 items-center gap-2 rounded-button px-3 font-semibold text-muted hover:bg-hover hover:text-ink focus-visible:outline-2 focus-visible:outline-ring"
                        aria-haspopup="dialog" :aria-expanded="sheetOpen" @click="sheetOpen = true">
                    <SlidersHorizontal />
                    Filters
                </button>
            </MobileHeader>
            <header class="border-b border-line px-6 md:px-8 py-3" :class="{'hidden md:block': collapsible && $slots.toolbar}">
                <slot name="toolbar">
                    <h1 class="font-heading text-xl font-semibold text-ink">{{ title }}</h1>
                </slot>
            </header>
            <main id="main-content" tabindex="-1" class="md:flex-1 md:overflow-auto px-6 md:px-8 py-4 pb-24 md:pb-4 focus:outline-none"
                  :class="{relative: contentRelative}">
                <!-- The page's own notes and links, in the sidebar at desktop width and above the content on a phone -->
                <div v-if="!collapsible" class="mb-4 md:hidden"><slot name="sidebar" /></div>
                <slot />
            </main>
        </div>

        <BottomNav v-if="columnsVisible" :current="current" :share-href="shareHref" />
        <FilterSheet v-if="collapsible" :open="sheetOpen" @close="sheetOpen = false">
            <slot name="toolbar" />
            <slot name="sidebar" />
        </FilterSheet>
    </div>
</template>
