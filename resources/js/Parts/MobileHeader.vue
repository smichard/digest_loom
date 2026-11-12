<script setup>
import BrandLogo from './BrandLogo.vue';

// The compact header at phone width: the logo, and a control (slot) such as the filter button.
</script>

<template>
    <div class="sticky top-0 z-30 flex items-center justify-between border-b border-line bg-surface px-4 py-2 md:hidden">
        <Link href="./" class="flex h-11 items-center rounded-button focus-visible:outline-2 focus-visible:outline-ring" aria-label="Digest Loom, posts">
            <BrandLogo class="h-8" />
        </Link>
        <slot />
    </div>
</template>
