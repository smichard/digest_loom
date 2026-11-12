<script setup>
import AppNav from './AppNav.vue';

// The destinations as a bar at the bottom of the screen at phone width, clear of the home indicator.
defineProps({
    current: {type: String, default: null},
    shareHref: {type: String, default: 'share'},
});
</script>

<template>
    <div class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-surface md:hidden"
         :style="{paddingBottom: 'env(safe-area-inset-bottom)', paddingLeft: 'env(safe-area-inset-left)', paddingRight: 'env(safe-area-inset-right)'}">
        <AppNav layout="bar" :current="current" :share-href="shareHref" />
    </div>
</template>
